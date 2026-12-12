#!/bin/bash
# Test de concurrence : N sessions réservent EN MÊME TEMPS le même créneau pour le même praticien.
# Résultat attendu : exactement 1 réservation créée (302), toutes les autres refusées (409).
BASE="${1:-http://127.0.0.1:8080}"; N="${2:-10}"
TMP=$(mktemp -d)
D=$(for i in 10 11 12 13 14 15 16; do d=$(date -d "+$i day" +%F); [ "$(date -d "$d" +%w)" -le 4 ] && { echo $d; break; }; done)
for i in $(seq 1 $N); do   # préparation : une session connectée par client
  J="$TMP/j$i"
  T=$(curl -s -c $J "$BASE/login.php" | grep -o 'name="_csrf" value="[^"]*"' | sed 's/.*value="//;s/"//')
  curl -s -o /dev/null -b $J -c $J -d "_csrf=$T&email=secretaire@cabinet.dz&password=Secret@2026" "$BASE/login.php"
  curl -s -b $J -c $J "$BASE/rendez-vous/index.php?action=create" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//' > "$TMP/t$i"
done
for i in $(seq 1 $N); do   # tir simultané
  ( curl -s -o /dev/null -w '%{http_code}\n' -b "$TMP/j$i" -d "_csrf=$(cat $TMP/t$i)&patient_id=$((i % 12 + 1))&praticien_id=3&date=$D&heure=16:00&duree=30&motif=course-$i" \
      "$BASE/rendez-vous/index.php?action=store" >> "$TMP/codes" ) &
done
wait
echo "Codes HTTP : $(sort "$TMP/codes" | uniq -c | tr '\n' ' ')"
CREATED=$(mariadb -uroot cabinet_dentaire -N -e "select count(*) from rendez_vous where praticien_id=3 and date_rdv='$D 16:00:00' and statut<>'annule'")
echo "Rendez-vous réellement créés en base : $CREATED"
[ "$CREATED" = "1" ] && echo "[OK] un seul rendez-vous créé malgré $N requêtes simultanées" || echo "[FAIL] chevauchement possible !"
OVER=$(mariadb -uroot cabinet_dentaire -N -e "select count(*) from rendez_vous a join rendez_vous b on a.praticien_id=b.praticien_id and a.id<b.id and a.statut<>'annule' and b.statut<>'annule' and a.date_rdv<b.date_fin and a.date_fin>b.date_rdv")
echo "Paires de rendez-vous qui se chevauchent dans toute la base : $OVER"
[ "$OVER" = "0" ] && echo "[OK] base cohérente" || echo "[FAIL] incohérence"
rm -rf "$TMP"
