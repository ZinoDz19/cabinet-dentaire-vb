# PHASE 1 - Analyse et conception

## Regles metier cles
1. Pas de chevauchement de rendez-vous pour un meme praticien (meme avec requetes simultanees).
2. Montant total = somme des tarifs des soins du rendez-vous ; le tarif est fige (tarif_applique).
3. On ne supprime pas un patient/praticien/soin deja utilise ; les RDV sont annules, jamais supprimes.

## Roles et permissions (propositions)
| Fonctionnalite | Secretaire | Praticien |
|---|---|---|
| Dashboard | Global | Ses donnees |
| Patients : lister/rechercher/consulter | Oui | Oui |
| Patients : ajouter/modifier/supprimer | Oui | Non |
| Praticiens : CRUD | Oui | Non (son profil) |
| Soins : CRUD et tarifs | Oui | Non (consultation) |
| RDV : creer/modifier/annuler | Oui | Non |
| RDV : marquer realise + associer soins | Oui | Oui (les siens) |
| Agenda | Tous (filtre) | Le sien |
| Statistiques / CA global | Globales | Les siennes / non |

## Modele relationnel
- patients 1-N rendez_vous ; praticiens 1-N rendez_vous
- rendez_vous N-N soins via rendez_vous_soins
- utilisateurs N-0..1 praticiens (praticien_id nullable)

Tables (ajouts du TP signales par +) :
- patients(id, nom, prenom, date_naissance, telephone, email) index (nom, prenom)
- praticiens(id, nom, specialite)
- soins(id, libelle, tarif)
- rendez_vous(id, patient_id, praticien_id, date_rdv, +date_fin, motif, statut)
  index (praticien_id, date_rdv, date_fin), (date_rdv), (statut, date_rdv)
- rendez_vous_soins(rdv_id, soin_id, +tarif_applique) PK (rdv_id, soin_id)
- utilisateurs(id, nom, email UNIQUE, mot_de_passe_hash, role, praticien_id)

Justification des ajouts :
- date_fin : necessaire pour detecter un chevauchement (debut < fin_existant ET fin > debut_existant).
- tarif_applique : conserve le tarif au moment de la facturation (historique du CA correct).
- patient_id / praticien_id NOT NULL : un RDV sans patient ou praticien n'a pas de sens.
- Pas de table factures : montant calcule depuis les soins ; facture = page imprimable.

Cles etrangeres :
- rendez_vous.patient_id, praticien_id : ON DELETE RESTRICT
- rendez_vous_soins.rdv_id : ON DELETE CASCADE ; soin_id : RESTRICT
- utilisateurs.praticien_id : RESTRICT

Statuts : prevu -> realise | annule (etats finaux, non modifiables).

## Diagramme de classes
AbstractModel (abstract, JsonSerializable) : id, getId(), toArray()
- Personne (abstract) : nom, getNomComplet() abstraite
  - Patient (prenom, dateNaissance, telephone, email)
  - Praticien (specialite)
  - Utilisateur (email, motDePasseHash, role, praticienId)
- Soin (libelle, tarif)
- RendezVous (patientId, praticienId, dateRdv, dateFin, motif, statut)
Enums : Role {Secretaire, Praticien}, StatutRendezVous {Prevu, Realise, Annule}

RepositoryInterface : findById, findAll, delete
AbstractRepository (detient PDO) <- PatientRepository, PraticienRepository, SoinRepository,
RendezVousRepository (findOverlapping, findByDate, findByPraticien), UtilisateurRepository (findByEmail)
StatistiqueRepository (lecture seule)
create()/update() hors interface : un parametre ne peut pas etre restreint dans une classe fille en PHP.

Services : AuthService, RendezVousService (chevauchement + transaction), FacturationService
Controllers : AbstractController (render, json, requireRole, redirect) <- Auth, Dashboard, Patient,
Praticien, RendezVous, Soin, Agenda, Statistique
Exceptions : AppException <- ValidationException, AuthenticationException, AuthorizationException,
NotFoundException, ConflictException

## Strategie anti-chevauchement
Transaction + SELECT ... FOR UPDATE sur la ligne du praticien, verification de chevauchement
(RDV annules ignores), insertion, commit. Details en Phase 6.

## Decisions a valider avant la Phase 2
1. Droits du praticien (tableau ci-dessus)
2. Durees : 15/30/45/60/90 min (defaut 30)
3. Facturation : tarif_applique + facture imprimable
4. Comptes crees par script database/create_users.php
5. Devise : DA ou euro ?
6. Horaires 08h-18h, jours d'ouverture a preciser
7. "Realise" autorise seulement si l'heure de debut est passee ?
8. Version XAMPP / OS (XAMPP = MariaDB)
