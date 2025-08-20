package com.demo;
 
import jakarta.ws.rs.*; // import de @Path, @GET, @Produces
import jakarta.ws.rs.core.MediaType; // import de MediaType
 
// Cette classe est un endpoint pour notre API REST
@Path("/hello")
public class HelloResource {
    @GET // méthode HTTP GET
    @Produces(MediaType.TEXT_PLAIN) // ce que notre méthode produit (ici du texte brut)
    public String hello() {
        return "Hello from Jakarta EE"; // réponse de la méthode
    }
 
    @GET
    @Produces(MediaType.APPLICATION_JSON) // cette méthode produit du JSON
    @Path("/{nameParam}") // cette méthode prend un paramètre de chemin
    public Message helloName(@PathParam("nameParam") String name, @QueryParam("lang") String language) {
        return new Message("Bonjour " + name + (language != null ? " dans la langue " + language : ""));
    }
 
    // Classe interne pour représenter un message (JSON)
    public static class Message {
        public String text;
 
        // Constructeur pour initialiser le message
        public Message(String text) {
            this.text = text;
        }
    }
 
}
 
 