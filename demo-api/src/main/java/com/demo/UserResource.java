package com.demo;
 
import jakarta.ws.rs.*; // import de @Path, @POST, @Consumes, @Produces
import jakarta.ws.rs.core.MediaType; // import de MediaType
import com.demo.dto.User; // import de notre classe User
 
// Cette classe est un endpoint pour notre API REST
@Path("/user")
// Cette classe gère les opérations liées aux utilisateurs
public class UserResource {
 
    // Classe interne pour représenter un utilisateur (JSON)
    public static class ResponseMessage {
        public String message;
 
        public ResponseMessage(String message) {
            this.message = message;
        }
    }
 
    @POST // méthode HTTP POST
    @Consumes(MediaType.APPLICATION_JSON) // cette méthode consomme du JSON
    @Produces(MediaType.APPLICATION_JSON) // cette méthode produit du JSON
    // Cette méthode crée un nouvel utilisateur
    public ResponseMessage createUser(User user) {
        return new ResponseMessage("Utilisateur " + user.name + " (" + user.age + " ans) créé");
    }
}
 