#!/bin/bash
 
echo "==> Compilation du projet Maven..."
mvn clean package || { echo "❌ Build failed"; exit 1; }
 
echo "==> Lancement avec Payara Micro..."
java -jar payara-micro.jar --deploy target/demo-api.war --noCluster