# **Cahier des charges PawFlow AI** 

## **Plateforme intelligente de gestion d'un cabinet vétérinaire avec triage assisté par IA**

## **1\. Contexte**

Les cabinets vétérinaires reçoivent quotidiennement des demandes de rendez-vous pour des consultations de routine (vaccination, contrôle, suivi) ainsi que des situations pouvant relever de l'urgence. Aujourd'hui, ces demandes sont souvent traitées manuellement par téléphone ou par messagerie, ce qui complique la priorisation des cas urgents et l'organisation du planning. Le projet PawFlow AI vise à développer une plateforme web permettant aux propriétaires d'animaux de prendre rendez-vous en ligne tout en intégrant une intelligence artificielle capable d'analyser le motif de consultation afin d'aider le cabinet à prioriser les rendez-vous. L'IA ne prend jamais la décision finale : elle propose un niveau de priorité, tandis que le vétérinaire conserve le contrôle sur le planning.

## **2\. Objectifs**

Développer une application web permettant de :

1. gérer les propriétaires et leurs animaux ;  
2. gérer les rendez-vous ;  
3. analyser automatiquement les demandes grâce à l'IA ;  
4. proposer un créneau adapté selon le niveau de priorité ;  
5. gérer le planning du cabinet ;  
6. conserver le dossier médical de chaque animal ;  
7. gérer les rappels de vaccination ;  
8. notifier les utilisateurs des changements concernant leurs rendez-vous.

## **3\. Public cible**

* **Propriétaire d'animaux :** Gérer ses animaux, prendre rendez-vous, consulter l'historique médical, recevoir les rappels de vaccination.  
* **Vétérinaire :** Gérer le planning, consulter les demandes, valider ou modifier les priorités proposées par l'IA, assurer le suivi médical.  
* **Administrateur (optionnel) :** Gérer les comptes utilisateurs, superviser le système.

## **4\. Périmètre**

L'application permet :

* l'inscription et la connexion ;  
* la gestion des animaux ;  
* la prise de rendez-vous ;  
* l'analyse IA des demandes ;  
* la proposition automatique d'un créneau ;  
* la gestion du planning ;  
* le carnet médical ;  
* les rappels de vaccination.

L'application ne permet pas :

* le paiement en ligne ;  
* la téléconsultation ;  
* la gestion de plusieurs cliniques ;  
* l'achat de médicaments.

## **5\. Fonctionnalités**

* **Authentification :** Laravel Sanctum.  
* **Gestion des animaux :** Ajouter, modifier, supprimer, historique médical.  
* **Demande de rendez-vous :** Choix animal, description, préférence date. Réponse HTTP 202 Accepted.  
* **Analyse IA :** Analyse symptômes, durée, état, priorité, justification, drapeaux rouges.  
* **Attribution automatique :** Routine (prochain libre), Prioritaire (sous 48h), Urgence (disponible jour J \+ notification).  
* **Planning :** Quotidien/hebdo, priorité, confirmation.  
* **Consultation :** Observations, diagnostic, traitements, dossier médical.  
* **Vaccinations :** Rappels automatiques via Scheduled Job.  
* **Notifications :** États rendez-vous, rappels vaccinaux, urgences.  
* **Tableau de bord :** Vue adaptée pour vétérinaire et propriétaire.

## **6\. Intelligence Artificielle**

Analyse du motif, extraction symptômes, niveau de gravité, explication.

## **7\. Règles métier**

* Propriétaire authentifié.  
* Rendez-vous lié à un animal.  
* Analyse IA préalable.  
* IA non décisionnaire.  
* Priorité modifiable par le vétérinaire.  
* Rappels automatiques.  
* Rendez-vous terminé immuable.

## **8\. Contraintes techniques**

* **Backend :** Laravel 12, PHP 8.4.  
* **Base :** MySQL.  
* **Auth :** Laravel Sanctum.  
* **IA :** SDK laravel/ai, Structured Output.  
* **Tests :** Pest.  
* **Documentation :** Scribe.  
* **Docker :** Docker & Docker Compose.  
* **CI/CD :** GitHub Actions.  
* **Déploiement :** Railway / Render / Azure.

## **9\. User Stories**

# 

**Epic 1 — Authentification**

* **US-01 : Créer un compte —** En tant que propriétaire d'animal, je souhaite créer un compte afin de pouvoir utiliser la plateforme.  
* **US-02 : Se connecter —** En tant que utilisateur, je souhaite me connecter afin de gérer mes animaux et mes rendez-vous.  
* **US-03 : Se déconnecter —** En tant que utilisateur, je souhaite me déconnecter afin de sécuriser mon compte.  
* **US-04 : Modifier mon profil —** En tant que utilisateur, je souhaite modifier mes informations personnelles afin de maintenir mon profil à jour.

**Epic 2 — Gestion des animaux**

* **US-05 : Ajouter un animal —** En tant que propriétaire, je souhaite enregistrer un nouvel animal afin de pouvoir demander des rendez-vous pour lui.  
* **US-06 : Consulter mes animaux —** En tant que propriétaire, je souhaite consulter la liste de mes animaux afin de gérer leur suivi médical.  
* **US-07 : Modifier un animal —** En tant que propriétaire, je souhaite modifier les informations d'un animal afin de garder ses données exactes.  
* **US-08 : Supprimer un animal —** En tant que propriétaire, je souhaite supprimer un animal afin de retirer un animal que je ne possède plus.  
* **US-09 : Consulter le dossier médical —** En tant que propriétaire, je souhaite consulter l'historique médical de mon animal afin de suivre son état de santé.

**Epic 3 — Demande de rendez-vous**

* **US-10 : Créer une demande de rendez-vous —** En tant que propriétaire, je souhaite décrire le problème de mon animal et demander un rendez-vous afin de recevoir une prise en charge adaptée.  
* **US-11 : Suivre l'analyse —** En tant que propriétaire, je souhaite voir que ma demande est en cours d'analyse afin de connaître son avancement.  
* **US-12 : Recevoir une proposition de créneau —** En tant que propriétaire, je souhaite recevoir un créneau proposé automatiquement afin de confirmer mon rendez-vous.  
* **US-13 : Confirmer un rendez-vous —** En tant que propriétaire, je souhaite accepter le créneau proposé afin de réserver définitivement mon rendez-vous.  
* **US-14 : Annuler un rendez-vous —** En tant que propriétaire, je souhaite annuler un rendez-vous afin de libérer le créneau.

**Epic 4 — Analyse IA**

* **US-15 : Analyser le motif —** En tant que système, je souhaite envoyer le motif à l'IA afin de déterminer le niveau de priorité.  
* **US-16 : Consulter l'analyse IA —** En tant que vétérinaire, je souhaite consulter les symptômes extraits, la justification et le niveau proposé afin de préparer la consultation.  
* **US-17 : Modifier la priorité —** En tant que vétérinaire, je souhaite modifier la priorité proposée par l'IA afin de garder la décision finale.

**Epic 5 — Gestion des disponibilités**

* **US-18 : Définir les disponibilités —** En tant que vétérinaire, je souhaite définir mes horaires de consultation afin de permettre au système de proposer des créneaux.  
* **US-19 : Modifier les disponibilités —** En tant que vétérinaire, je souhaite modifier mes créneaux disponibles afin de adapter mon planning.

**Epic 6 — Planning vétérinaire**

* **US-20 : Consulter le planning —** En tant que vétérinaire, je souhaite consulter les rendez-vous du jour afin de préparer mes consultations.  
* **US-21 : Voir les urgences —** En tant que vétérinaire, je souhaite identifier rapidement les urgences afin de les traiter en priorité.  
* **US-22 : Modifier un rendez-vous —** En tant que vétérinaire, je souhaite déplacer ou annuler un rendez-vous afin de gérer les imprévus.

**Epic 7 — Consultation**

* **US-23 : Ajouter une consultation —** En tant que vétérinaire, je souhaite enregistrer mes observations afin de conserver un suivi médical.  
* **US-24 : Ajouter un diagnostic —** En tant que vétérinaire, je souhaite enregistrer un diagnostic afin de documenter l'état de santé de l'animal.  
* **US-25 : Ajouter un traitement —** En tant que vétérinaire, je souhaite enregistrer un traitement afin de suivre les soins prescrits.

**Epic 8 — Vaccination**

* **US-26 : Ajouter un vaccin —** En tant que vétérinaire, je souhaite enregistrer une vaccination afin de mettre à jour le carnet de santé.  
* **US-27 : Générer un rappel —** En tant que système, je souhaite détecter les vaccins arrivant à échéance afin de prévenir le propriétaire.

**Epic 9 — Notifications**

* **US-28 : Notification de rendez-vous —** En tant que propriétaire, je souhaite être informé lorsqu'un rendez-vous est confirmé, déplacé ou annulé.  
* **US-29 : Notification d'urgence —** En tant que vétérinaire, je souhaite recevoir une notification lorsqu'une demande urgente est détectée.  
* **US-30 : Notification de rappel —** En tant que propriétaire, je souhaite recevoir un rappel avant la date d'un vaccin.

**Epic 10 — Tableau de bord**

* **US-31 : Tableau de bord vétérinaire —** En tant que vétérinaire, je souhaite visualiser les rendez-vous du jour, les urgences et les rappels afin de gérer efficacement mon activité.  
* **US-32 : Tableau de bord propriétaire —** En tant que propriétaire, je souhaite consulter mes prochains rendez-vous et l'historique de mes animaux afin de suivre leur santé.

