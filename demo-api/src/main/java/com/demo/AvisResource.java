package com.demo;

import jakarta.ws.rs.*;
import jakarta.ws.rs.core.MediaType;
import jakarta.ws.rs.core.Response;
import java.sql.*;
import java.util.ArrayList;
import java.util.List;

@Path("/avis")
public class AvisResource {

    // Chemin vers la base de données SQLite (relatif au projet principal)
    private static final String DB_PATH = "jdbc:sqlite:../var/data_dev.db";

    // Bloc statique pour charger le pilote SQLite
    static {
        try {
            Class.forName("org.sqlite.JDBC");
        } catch (ClassNotFoundException e) {
            throw new RuntimeException("Pilote SQLite non trouvé", e);
        }
    }

    // Classes internes pour les réponses
    public static class SuccessMessage {
        public String message;
        public int id;

        public SuccessMessage(String message) {
            this.message = message;
        }

        public SuccessMessage(String message, int id) {
            this.message = message;
            this.id = id;
        }
    }

    public static class ErrorMessage {
        public String error;

        public ErrorMessage(String error) {
            this.error = error;
        }
    }

    public static class AvisStats {
        public double noteMoyenne;
        public int nombreAvis;
        public List<Avis> avis;

        public AvisStats() {
            this.avis = new ArrayList<>();
        }
    }

    // GET /avis/{userId} - Récupérer les avis d'un utilisateur avec sa note moyenne
    @GET
    @Path("/{userId}")
    @Produces(MediaType.APPLICATION_JSON)
    public Response getAvisForUser(@PathParam("userId") int userId) {
        try (Connection conn = DriverManager.getConnection(DB_PATH)) {
            // Récupérer tous les avis pour cet utilisateur
            String sql = "SELECT * FROM avis WHERE pour = ? ORDER BY id DESC";
            PreparedStatement pstmt = conn.prepareStatement(sql);
            pstmt.setInt(1, userId);
            ResultSet rs = pstmt.executeQuery();

            AvisStats stats = new AvisStats();
            double sommeNotes = 0;
            int count = 0;

            while (rs.next()) {
                Avis avis = new Avis(
                    rs.getInt("id"),
                    rs.getString("description"),
                    rs.getInt("note"),
                    rs.getInt("de"),
                    rs.getInt("pour")
                );
                stats.avis.add(avis);
                sommeNotes += rs.getInt("note");
                count++;
            }

            stats.nombreAvis = count;
            stats.noteMoyenne = count > 0 ? Math.round((sommeNotes / count) * 100.0) / 100.0 : 0;

            return Response.ok(stats).build();

        } catch (SQLException e) {
            return Response.status(Response.Status.INTERNAL_SERVER_ERROR)
                    .entity(new ErrorMessage("Erreur lors de la récupération des avis: " + e.getMessage()))
                    .build();
        }
    }

    // POST /avis - Créer un nouvel avis
    @POST
    @Consumes(MediaType.APPLICATION_JSON)
    @Produces(MediaType.APPLICATION_JSON)
    public Response createAvis(Avis avis) {
        // Validation des données
        if (avis.description == null || avis.description.trim().isEmpty()) {
            return Response.status(Response.Status.BAD_REQUEST)
                    .entity(new ErrorMessage("La description est obligatoire"))
                    .build();
        }

        if (avis.note < 1 || avis.note > 5) {
            return Response.status(Response.Status.BAD_REQUEST)
                    .entity(new ErrorMessage("La note doit être entre 1 et 5"))
                    .build();
        }

        if (avis.de <= 0 || avis.pour <= 0) {
            return Response.status(Response.Status.BAD_REQUEST)
                    .entity(new ErrorMessage("Les identifiants des utilisateurs doivent être positifs"))
                    .build();
        }

        if (avis.de == avis.pour) {
            return Response.status(Response.Status.BAD_REQUEST)
                    .entity(new ErrorMessage("Un utilisateur ne peut pas se donner un avis à lui-même"))
                    .build();
        }

        try (Connection conn = DriverManager.getConnection(DB_PATH)) {
            // Vérifier que les utilisateurs existent
            String checkUserSql = "SELECT COUNT(*) FROM utilisateur WHERE id = ?";
            
            PreparedStatement checkStmt = conn.prepareStatement(checkUserSql);
            checkStmt.setInt(1, avis.de);
            ResultSet rs = checkStmt.executeQuery();
            if (rs.getInt(1) == 0) {
                return Response.status(Response.Status.BAD_REQUEST)
                        .entity(new ErrorMessage("L'utilisateur donneur d'avis (id: " + avis.de + ") n'existe pas"))
                        .build();
            }

            checkStmt.setInt(1, avis.pour);
            rs = checkStmt.executeQuery();
            if (rs.getInt(1) == 0) {
                return Response.status(Response.Status.BAD_REQUEST)
                        .entity(new ErrorMessage("L'utilisateur receveur d'avis (id: " + avis.pour + ") n'existe pas"))
                        .build();
            }

            // Insérer le nouvel avis
            String sql = "INSERT INTO avis (description, note, de, pour) VALUES (?, ?, ?, ?)";
            PreparedStatement pstmt = conn.prepareStatement(sql);
            pstmt.setString(1, avis.description);
            pstmt.setInt(2, avis.note);
            pstmt.setInt(3, avis.de);
            pstmt.setInt(4, avis.pour);

            int affectedRows = pstmt.executeUpdate();
            if (affectedRows > 0) {
                // Récupérer le dernier ID inséré
                Statement stmt = conn.createStatement();
                ResultSet rsId = stmt.executeQuery("SELECT last_insert_rowid()");
                if (rsId.next()) {
                    int newId = rsId.getInt(1);
                    return Response.status(Response.Status.CREATED)
                            .entity(new SuccessMessage("Avis créé avec succès", newId))
                            .build();
                }
            }

            return Response.status(Response.Status.INTERNAL_SERVER_ERROR)
                    .entity(new ErrorMessage("Erreur lors de la création de l'avis"))
                    .build();

        } catch (SQLException e) {
            return Response.status(Response.Status.INTERNAL_SERVER_ERROR)
                    .entity(new ErrorMessage("Erreur de base de données: " + e.getMessage()))
                    .build();
        }
    }

    // DELETE /avis/{id} - Supprimer un avis
    @DELETE
    @Path("/{id}")
    @Produces(MediaType.APPLICATION_JSON)
    public Response deleteAvis(@PathParam("id") int avisId) {
        try (Connection conn = DriverManager.getConnection(DB_PATH)) {
            // Vérifier que l'avis existe
            String checkSql = "SELECT COUNT(*) FROM avis WHERE id = ?";
            PreparedStatement checkStmt = conn.prepareStatement(checkSql);
            checkStmt.setInt(1, avisId);
            ResultSet rs = checkStmt.executeQuery();
            
            if (rs.getInt(1) == 0) {
                return Response.status(Response.Status.NOT_FOUND)
                        .entity(new ErrorMessage("Avis non trouvé"))
                        .build();
            }

            // Supprimer l'avis
            String sql = "DELETE FROM avis WHERE id = ?";
            PreparedStatement pstmt = conn.prepareStatement(sql);
            pstmt.setInt(1, avisId);

            int affectedRows = pstmt.executeUpdate();
            if (affectedRows > 0) {
                return Response.ok(new SuccessMessage("Avis supprimé avec succès")).build();
            } else {
                return Response.status(Response.Status.INTERNAL_SERVER_ERROR)
                        .entity(new ErrorMessage("Erreur lors de la suppression"))
                        .build();
            }

        } catch (SQLException e) {
            return Response.status(Response.Status.INTERNAL_SERVER_ERROR)
                    .entity(new ErrorMessage("Erreur de base de données: " + e.getMessage()))
                    .build();
        }
    }

    // GET /avis - Récupérer tous les avis (pour debug)
    @GET
    @Produces(MediaType.APPLICATION_JSON)
    public Response getAllAvis() {
        try (Connection conn = DriverManager.getConnection(DB_PATH)) {
            String sql = "SELECT * FROM avis ORDER BY id DESC";
            PreparedStatement pstmt = conn.prepareStatement(sql);
            ResultSet rs = pstmt.executeQuery();

            List<Avis> avisList = new ArrayList<>();
            while (rs.next()) {
                Avis avis = new Avis(
                    rs.getInt("id"),
                    rs.getString("description"),
                    rs.getInt("note"),
                    rs.getInt("de"),
                    rs.getInt("pour")
                );
                avisList.add(avis);
            }

            return Response.ok(avisList).build();

        } catch (SQLException e) {
            return Response.status(Response.Status.INTERNAL_SERVER_ERROR)
                    .entity(new ErrorMessage("Erreur lors de la récupération des avis: " + e.getMessage()))
                    .build();
        }
    }
}
