package com.demo;
 
 
// DTO (Data Transfer Object) pour représenter un article
// Utilisé pour la sérialisation/désérialisation JSON dans les ressources REST
public class Article {
    public int id;
    public String title;
    public String content;
 
    public Article() {} // requis pour la désérialisation JSON
 
    public Article(int id, String title, String content) {
        this.id = id;
        this.title = title;
        this.content = content;
    }
}