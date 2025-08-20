package com.demo;
 
import jakarta.ws.rs.*;
import jakarta.ws.rs.core.MediaType;
import java.util.*;
@Path("/articles") // Accessible via /api/articles (URL de base /api définie dans DemoApplication)
@Produces(MediaType.APPLICATION_JSON) // @Produces(MediaType.APPLICATION_JSON): réponse en JSON
@Consumes(MediaType.APPLICATION_JSON) // @Consumes(MediaType.APPLICATION_JSON): accepte les requêtes JSON
// La classe ArticleResource gère les opérations CRUD pour les articles
// (controller REST)
public class ArticleResource {
    // Stockage des articles en mémoire :
    private static final Map<Integer, Article> articles = new HashMap<>();
    // ID courant pour les nouveaux articles
    private static int currentId = 1;
 
    @GET
    public Collection<Article> list() {
        return articles.values();
    }
 
    @GET
    @Path("/{id}")
    public Article get(@PathParam("id") int id) {
        Article article = articles.get(id);
        if (article == null) {
            throw new NotFoundException("Article not found");
        }
        return article;
    }
 
    @POST
    public Article create(Article article) {
        article.id = currentId++;
        articles.put(article.id, article);
        return article;
    }
 
    @PUT
    @Path("/{id}")
    public Article update(@PathParam("id") int id, Article updated) {
        Article existing = articles.get(id);
        if (existing == null) {
            throw new NotFoundException("Article not found");
        }
        existing.title = updated.title;
        existing.content = updated.content;
        return existing;
    }
 
    @DELETE
    @Path("/{id}")
    public void delete(@PathParam("id") int id) {
        articles.remove(id);
    }
}