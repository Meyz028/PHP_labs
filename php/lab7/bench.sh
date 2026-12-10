set -u
TAG="${1:?before|after}"
BASE="http://localhost:8000/api.php?resource=teams"
CITY="%D0%9C%D1%96%D1%81%D1%82%D0%BE%207"   # «Місто 7»
OUT="bench_${TAG}.txt"; : > "$OUT"

run() {  # name n c url
  rm -f /tmp/league_cache_*.json            # холодний кеш на старті кожного сценарію
  echo "== $1 ==" | tee -a "$OUT"
  ab -s 300 -n "$2" -c "$3" "$4" 2>/dev/null \
    | grep -E "Requests per second|Time per request|Failed requests" | tee -a "$OUT"
}

run "slow (N+1)" 3 1  "$BASE&mode=slow"
run "fast (GROUP BY)"   500 10 "$BASE&mode=fast"
run "cached"            500 10 "$BASE&mode=cached"
run "fast + city"       500 10 "$BASE&mode=fast&city=$CITY"
echo "Збережено у $OUT"
