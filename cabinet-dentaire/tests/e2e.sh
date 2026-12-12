#!/bin/bash
# Tests de bout en bout (HTTP réels) : ./tests/e2e.sh [URL_DE_BASE]
# Prérequis : serveur lancé, base importée (database/schema.sql), curl.
BASE="${1:-http://127.0.0.1:8080}"
TMP=$(mktemp -d); PASS=0; FAIL=0
ok()   { PASS=$((PASS+1)); echo "  [OK]   $1"; }
ko()   { FAIL=$((FAIL+1)); echo "  [FAIL] $1"; }
check(){ if [ "$2" = "$3" ]; then ok "$1"; else ko "$1 (attendu '$3', obtenu '$2')"; fi; }
has()  { if grep -q -- "$3" "$2"; then ok "$1"; else ko "$1 (texte absent: $3)"; fi; }
hasnt(){ if grep -q -- "$3" "$2"; then ko "$1 (texte présent: $3)"; else ok "$1"; fi; }
code() { curl -s -o "$TMP/out" -w '%{http_code}' "$@"; }
token(){ curl -s -b "$1" -c "$1" "$BASE/$2" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
login(){ # jar email password
  local t; t=$(token "$1" login.php)
  code -b "$1" -c "$1" -d "_csrf=$t&email=$2&password=$3" "$BASE/login.php"
}
post(){ # jar page token_page url-with-action fields...
  local jar=$1 tp=$2 path=$3; shift 3
  local t; t=$(token "$jar" "$tp")
  code -b "$jar" -c "$jar" -d "_csrf=$t" "$@" "$BASE/$path"
}
S="$TMP/sec"; P="$TMP/prat"
echo "== 1. Authentification"
check "dashboard sans connexion => redirection" "$(code "$BASE/dashboard.php")" 302
check "login (GET)" "$(code "$BASE/login.php")" 200
check "mauvais mot de passe => 401" "$(login $S secretaire@cabinet.dz mauvais)" 401
has   "message d'erreur générique" "$TMP/out" "incorrect"
check "POST login sans CSRF => 403" "$(code -c $TMP/x -d 'email=secretaire@cabinet.dz&password=Secret@2026' $BASE/login.php)" 403
check "login secrétaire OK => 302" "$(login $S secretaire@cabinet.dz 'Secret@2026')" 302
check "dashboard" "$(code -b $S $BASE/dashboard.php)" 200
has "cartes du dashboard" "$TMP/out" "Chiffre d"
echo "== 2. Pages (secrétaire)"
for p in patients/index.php "patients/index.php?action=show&id=1" "patients/index.php?action=create" praticiens/index.php \
         "praticiens/index.php?action=show&id=1" soins/index.php rendez-vous/index.php "rendez-vous/index.php?action=show&id=14" \
         "rendez-vous/index.php?action=create" agenda/index.php statistiques/index.php api/stats.php; do
  check "GET $p" "$(code -b $S "$BASE/$p")" 200
done
check "action inconnue => 404" "$(code -b $S "$BASE/patients/index.php?action=hack")" 404
check "id invalide => 404" "$(code -b $S "$BASE/patients/index.php?action=show&id=abc")" 404
check "patient inexistant => 404" "$(code -b $S "$BASE/patients/index.php?action=show&id=99999")" 404
echo "== 3. Recherche LIKE"
code -b $S "$BASE/patients/index.php?q=bens" >/dev/null; has "trouve Bensalem" "$TMP/out" "BENSALEM"; hasnt "n'affiche pas Cherif" "$TMP/out" "CHERIF"
code -b $S "$BASE/patients/index.php?partial=1&q=cherif" >/dev/null; has "fragment AJAX" "$TMP/out" "CHERIF"; hasnt "fragment sans layout" "$TMP/out" "<html"
code -b $S --get --data-urlencode "q=' OR '1'='1" "$BASE/patients/index.php?partial=1" >/dev/null; has "injection SQL neutralisée" "$TMP/out" "Aucun patient"
code -b $S --get --data-urlencode "q=%" "$BASE/patients/index.php?partial=1" >/dev/null; has "% littéral échappé" "$TMP/out" "Aucun patient"
echo "== 4. CRUD patient + validation + XSS"
check "création invalide => 422" "$(post $S patients/index.php?action=create "patients/index.php?action=store" -d 'nom=&prenom=Zed&email=pasunmail&telephone=abc')" 422
has "erreur nom" "$TMP/out" "Le nom est obligatoire"; has "erreur e-mail" "$TMP/out" "adresse e-mail valide"
check "création XSS => 302" "$(post $S patients/index.php?action=create "patients/index.php?action=store" --data-urlencode 'nom=<script>alert(1)</script>' -d 'prenom=Xss&date_naissance=1990-01-01')" 302
code -b $S "$BASE/patients/index.php?q=Xss" >/dev/null; grep -qi "&lt;script&gt;" "$TMP/out" && ok "script échappé (XSS)" || ko "script échappé (XSS)"; grep -qi "<script>alert" "$TMP/out" && ko "balise <script> injectée" || ok "pas de <script> injecté"
NEWID=$(mariadb -uroot cabinet_dentaire -N -e "select max(id) from patients")
check "modification => 302" "$(post $S "patients/index.php?action=edit&id=$NEWID" "patients/index.php?action=update" -d "id=$NEWID&nom=Test&prenom=Modifie")" 302
check "suppression patient libre => 302" "$(post $S patients/index.php "patients/index.php?action=delete" -d "id=$NEWID")" 302
check "patient bien supprimé" "$(mariadb -uroot cabinet_dentaire -N -e "select count(*) from patients where id=$NEWID")" 0
post $S patients/index.php "patients/index.php?action=delete" -d "id=1" >/dev/null
check "patient avec RDV non supprimé" "$(mariadb -uroot cabinet_dentaire -N -e "select count(*) from patients where id=1")" 1
code -b $S "$BASE/patients/index.php" >/dev/null; has "message de conflit affiché" "$TMP/out" "suppression impossible"
check "POST sans CSRF => 403" "$(code -b $S -d 'id=2' "$BASE/patients/index.php?action=delete")" 403
check "GET sur action POST => 404" "$(code -b $S "$BASE/patients/index.php?action=delete&id=2")" 404
echo "== 5. Rendez-vous"
D=$(for i in 3 4 5 6 7 8 9; do d=$(date -d "+$i day" +%F); w=$(date -d "$d" +%w); [ "$w" -le 4 ] && { echo $d; break; }; done)
FIELDS="patient_id=2&praticien_id=2&date=$D&heure=09:00&duree=60&motif=Test"
check "création RDV => 302" "$(post $S rendez-vous/index.php?action=create "rendez-vous/index.php?action=store" -d "$FIELDS")" 302
RID=$(mariadb -uroot cabinet_dentaire -N -e "select max(id) from rendez_vous")
check "chevauchement exact => 409" "$(post $S rendez-vous/index.php?action=create "rendez-vous/index.php?action=store" -d "patient_id=3&praticien_id=2&date=$D&heure=09:30&duree=30")" 409
has "message de chevauchement" "$TMP/out" "chevauche"
check "bout à bout (10:00) => 302" "$(post $S rendez-vous/index.php?action=create "rendez-vous/index.php?action=store" -d "patient_id=3&praticien_id=2&date=$D&heure=10:00&duree=30")" 302
check "autre praticien même heure => 302" "$(post $S rendez-vous/index.php?action=create "rendez-vous/index.php?action=store" -d "patient_id=3&praticien_id=1&date=$D&heure=09:00&duree=30")" 302
check "hors horaires => 422" "$(post $S rendez-vous/index.php?action=create "rendez-vous/index.php?action=store" -d "patient_id=3&praticien_id=2&date=$D&heure=17:45&duree=30")" 422
check "jour fermé (vendredi) => 422" "$(post $S rendez-vous/index.php?action=create "rendez-vous/index.php?action=store" -d "patient_id=3&praticien_id=2&date=$(date -d 'next friday' +%F)&heure=09:00&duree=30")" 422
check "dans le passé => 422" "$(post $S rendez-vous/index.php?action=create "rendez-vous/index.php?action=store" -d "patient_id=3&praticien_id=2&date=2020-01-05&heure=09:00&duree=30")" 422
check "patient inexistant => 422" "$(post $S rendez-vous/index.php?action=create "rendez-vous/index.php?action=store" -d "patient_id=9999&praticien_id=2&date=$D&heure=14:00&duree=30")" 422
check "API dispo (occupé)" "$(code -b $S "$BASE/api/disponibilite.php?praticien_id=2&date=$D&heure=09:15&duree=30&patient_id=1")" 200; has "indisponible" "$TMP/out" '"available":false'
code -b $S "$BASE/api/disponibilite.php?praticien_id=2&date=$D&heure=15:00&duree=30&patient_id=1" >/dev/null; has "disponible" "$TMP/out" '"available":true'
check "modifier sans se chevaucher soi-même => 302" "$(post $S "rendez-vous/index.php?action=edit&id=$RID" "rendez-vous/index.php?action=update" -d "id=$RID&patient_id=2&praticien_id=2&date=$D&heure=09:15&duree=30&motif=Modifie")" 302
check "marquer réalisé un RDV futur => refusé (flash)" "$(post $S "rendez-vous/index.php?action=show&id=$RID" "rendez-vous/index.php?action=realise" -d "id=$RID")" 302
check "statut inchangé" "$(mariadb -uroot cabinet_dentaire -N -e "select statut from rendez_vous where id=$RID")" prevu
echo "== 6. Soins, montant, facture (RDV n°14 passé)"
mariadb -uroot cabinet_dentaire -e "update soins set tarif=2500 where id=1"
check "associer soins 1+2 => 302" "$(post $S "rendez-vous/index.php?action=show&id=14" "rendez-vous/index.php?action=soins" -d "id=14&soins[]=1&soins[]=2")" 302
check "montant provisoire (tarif 2500+4000)" "$(mariadb -uroot cabinet_dentaire -N -e "select sum(tarif_applique) from rendez_vous_soins where rdv_id=14")" 6500.00
check "soin inexistant => aucun changement" "$(post $S "rendez-vous/index.php?action=show&id=14" "rendez-vous/index.php?action=soins" -d "id=14&soins[]=1&soins[]=9999")" 302
check "transaction annulée (toujours 2 soins)" "$(mariadb -uroot cabinet_dentaire -N -e "select count(*) from rendez_vous_soins where rdv_id=14")" 2
check "marquer réalisé => 302" "$(post $S "rendez-vous/index.php?action=show&id=14" "rendez-vous/index.php?action=realise" -d "id=14")" 302
check "statut réalisé" "$(mariadb -uroot cabinet_dentaire -N -e "select statut from rendez_vous where id=14")" realise
mariadb -uroot cabinet_dentaire -e "update soins set tarif=9999 where id=1"
check "facture" "$(code -b $S "$BASE/rendez-vous/index.php?action=facture&id=14")" 200; NB=$(printf '\xc2\xa0'); has "tarif figé 2 500" "$TMP/out" "2${NB}500,00"; hasnt "nouveau tarif ignoré" "$TMP/out" "9${NB}999"
mariadb -uroot cabinet_dentaire -e "update soins set tarif=2000 where id=1"
check "RDV réalisé non modifiable (soins) - flash" "$(post $S "rendez-vous/index.php?action=show&id=14" "rendez-vous/index.php?action=soins" -d "id=14&soins[]=3")" 302
check "soins inchangés" "$(mariadb -uroot cabinet_dentaire -N -e "select count(*) from rendez_vous_soins where rdv_id=14")" 2
check "facture d'un RDV prévu => 409" "$(code -b $S "$BASE/rendez-vous/index.php?action=facture&id=$RID")" 409
check "annulation => 302" "$(post $S "rendez-vous/index.php?action=show&id=$RID" "rendez-vous/index.php?action=cancel" -d "id=$RID")" 302
check "statut annulé" "$(mariadb -uroot cabinet_dentaire -N -e "select statut from rendez_vous where id=$RID")" annule
check "modifier un RDV annulé => 409" "$(code -b $S "$BASE/rendez-vous/index.php?action=edit&id=$RID")" 409
check "créneau annulé de nouveau libre => 302" "$(post $S rendez-vous/index.php?action=create "rendez-vous/index.php?action=store" -d "patient_id=5&praticien_id=2&date=$D&heure=09:15&duree=30")" 302
echo "== 7. Statistiques"
code -b $S "$BASE/api/stats.php?mois=all" >/dev/null; has "JSON statuts" "$TMP/out" '"statuts"'; has "JSON CA mensuel" "$TMP/out" '"ca_mensuel"'
CA=$(code -b $S "$BASE/api/stats.php?mois=all" >/dev/null; grep -o '"ca_periode":[0-9.]*' "$TMP/out" | cut -d: -f2)
SQLCA=$(mariadb -uroot cabinet_dentaire -N -e "select coalesce(sum(rs.tarif_applique),0) from rendez_vous_soins rs join rendez_vous r on r.id=rs.rdv_id where r.statut='realise'")
check "CA API = CA SQL direct" "$(printf '%.2f' $CA)" "$(printf '%.2f' $SQLCA)"
code -b $S "$BASE/statistiques/index.php?mois=all" >/dev/null; has "page stats : tableau praticiens rempli" "$TMP/out" "Dr Benali Karim"; has "page stats : top patients" "$TMP/out" "Patients les plus fréquents"
code -b $S "$BASE/dashboard.php" >/dev/null; has "dashboard : RDV du jour listés" "$TMP/out" "Rendez-vous d"
echo "== 8. Rôle praticien (Dr Benali = praticien 1)"
check "login praticien" "$(login $P dr.benali@cabinet.dz 'Praticien@2026')" 302
check "praticien: liste patients OK" "$(code -b $P $BASE/patients/index.php)" 200
check "praticien: créer patient => 403" "$(code -b $P "$BASE/patients/index.php?action=create")" 403
check "praticien: liste praticiens => 403" "$(code -b $P "$BASE/praticiens/index.php")" 403
check "praticien: son profil" "$(code -b $P "$BASE/praticiens/index.php?action=show&id=1")" 200
check "praticien: profil d'un autre => 403" "$(code -b $P "$BASE/praticiens/index.php?action=show&id=2")" 403
check "praticien: son RDV (14)" "$(code -b $P "$BASE/rendez-vous/index.php?action=show&id=14")" 200
check "praticien: RDV d'un collègue (15) => 403" "$(code -b $P "$BASE/rendez-vous/index.php?action=show&id=15")" 403
check "praticien: créer RDV => 403" "$(code -b $P "$BASE/rendez-vous/index.php?action=create")" 403
check "praticien: annuler => 403" "$(post $P "rendez-vous/index.php?action=show&id=13" "rendez-vous/index.php?action=cancel" -d "id=13")" 403
check "praticien: réaliser RDV d'un collègue => 403" "$(post $P "rendez-vous/index.php?action=show&id=14" "rendez-vous/index.php?action=realise" -d "id=15")" 403
check "praticien: supprimer un soin => 403" "$(post $P "soins/index.php" "soins/index.php?action=delete" -d "id=2")" 403
code -b $P "$BASE/rendez-vous/index.php?praticien_id=2" >/dev/null; hasnt "filtre praticien forcé (pas de Haddad)" "$TMP/out" "Haddad"
code -b $P "$BASE/api/stats.php?mois=all&praticien_id=2" >/dev/null; hasnt "stats limitées à soi" "$TMP/out" "Haddad"
code -b $P "$BASE/agenda/index.php?praticien_id=2" >/dev/null; hasnt "agenda limité" "$TMP/out" "Haddad"
code -b $P "$BASE/patients/index.php?action=show&id=3" >/dev/null; hasnt "patient: pas les RDV des collègues" "$TMP/out" "Haddad"
echo "== 9. Déconnexion"
check "logout GET => pas de déconnexion" "$(code -b $P $BASE/logout.php)" 302
check "toujours connecté" "$(code -b $P $BASE/dashboard.php)" 200
check "logout POST => 302" "$(post $P dashboard.php logout.php)" 302
check "après logout => redirection login" "$(code -b $P $BASE/dashboard.php)" 302
echo "== 10. En-têtes de sécurité"
curl -sI "$BASE/login.php" > "$TMP/h"; has "CSP" "$TMP/h" "Content-Security-Policy"; has "nosniff" "$TMP/h" "nosniff"
curl -si "$BASE/login.php" | grep -qi "set-cookie.*httponly" && ok "cookie de session HttpOnly" || ko "cookie HttpOnly"
echo; echo "Résultat : $PASS réussis, $FAIL échecs"; rm -rf "$TMP"; [ $FAIL -eq 0 ]
