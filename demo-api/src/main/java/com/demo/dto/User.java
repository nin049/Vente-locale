package com.demo.dto;

public class User {
    public String name;
    public int age;

    public User() {
        // Constructeur par défaut requis pour la désérialisation JSON
    }
    public User(String name, int age) {
        this.name = name;
        this.age = age;
    }
}
