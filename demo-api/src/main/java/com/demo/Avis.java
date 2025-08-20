package com.demo;

// Classe pour représenter un avis
public class Avis {
    public int id;
    public String description;
    public int note;
    public int de; // ID de l'utilisateur qui donne l'avis
    public int pour; // ID de l'utilisateur qui reçoit l'avis

    // Constructeur par défaut nécessaire pour la sérialisation JSON
    public Avis() {}

    // Constructeur avec paramètres
    public Avis(int id, String description, int note, int de, int pour) {
        this.id = id;
        this.description = description;
        this.note = note;
        this.de = de;
        this.pour = pour;
    }

    // Constructeur sans ID pour la création
    public Avis(String description, int note, int de, int pour) {
        this.description = description;
        this.note = note;
        this.de = de;
        this.pour = pour;
    }
}
