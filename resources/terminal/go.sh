#!/bin/sh
# Visite interactive du Musée des Réussites (Nuit de l'Info 2026).
#
#   curl -sL __MUSEE_BASE__/go | sh
#
# Ce script ne fait qu'afficher les écrans envoyés par le musée et lui renvoyer
# les touches que tu tapes. Il n'installe rien et ne lit aucun autre fichier.
# Ses cookies (ta visite) et ses en-têtes vivent dans un dossier temporaire,
# effacé à la sortie, et ton terminal est remis comme avant, même sur Ctrl+C.

BASE='__MUSEE_BASE__'                    # l'adresse du musée
CALME=${MUSEE_CALME:-__MUSEE_CALME__}    # 1 = sans animation ni bip (?calme)
set -f                                   # pas de jokers : « ? » est une touche

# 1. Il faut curl et un vrai terminal (les touches se lisent sur /dev/tty,
#    puisque l'entrée de « sh » est ce script lui-même).
command -v curl >/dev/null 2>&1 || { echo "La visite a besoin de curl."; exit 1; }
if ! (: </dev/tty) 2>/dev/null; then
    echo "Pas de terminal interactif : lance la commande dans un vrai terminal."
    exit 1
fi

# 2. Dossier temporaire, et remise en état du terminal à la sortie.
DIR=$(mktemp -d 2>/dev/null || mktemp -d -t musee) || exit 1
JAR="$DIR/cookies" HEADERS="$DIR/en-tetes" KEYFILE="$DIR/touche"
SAVED=$(stty -g </dev/tty)
cleanup() {
    stty "$SAVED" </dev/tty 2>/dev/null
    printf '\033[0m\033[?25h' >/dev/tty
    command -v tput >/dev/null 2>&1 && tput rmcup >/dev/tty 2>/dev/null
    rm -rf "$DIR"
    printf 'Merci de ta visite ! Pour revenir : curl -sL %s/go | sh\n' "$BASE" >/dev/tty
}
trap cleanup EXIT
trap 'exit 130' INT TERM HUP
command -v tput >/dev/null 2>&1 && tput smcup >/dev/tty 2>/dev/null
printf '\033[?25l' >/dev/tty             # curseur caché pendant la visite

# 3. Lire un en-tête de la dernière réponse (HTTP/2 les écrit en minuscules).
header() {
    awk -v name="$1" 'BEGIN { name = tolower(name) }
        /^HTTP\// { value = "" }
        { sub(/\r$/, ""); i = index($0, ":") }
        i > 0 && tolower(substr($0, 1, i - 1)) == name {
            value = substr($0, i + 1); sub(/^ +/, "", value) }
        END { print value }' "$HEADERS"
}
status() { awk '/^HTTP\// { code = $2 } END { print code }' "$HEADERS"; }

# 4. Attendre une touche ($1 dixièmes de seconde). KEY vaut un caractère,
#    left/right/up/down/enter/esc, ou rien si le délai est écoulé.
readkey() {
    stty -icanon -echo min 0 time "$1" </dev/tty
    : >"$KEYFILE"
    dd bs=1 count=1 of="$KEYFILE" </dev/tty 2>/dev/null
    case $(od -A n -t x1 "$KEYFILE" | tr -d ' \n') in
        '') KEY= ;;
        0a|0d) KEY=enter ;;
        1b) stty min 0 time 1 </dev/tty  # flèches : ESC [ A, ou ESC O A
            case $(dd bs=1 count=2 </dev/tty 2>/dev/null) in
                '[A'|OA) KEY=up ;;    '[B'|OB) KEY=down ;;
                '[C'|OC) KEY=right ;; '[D'|OD) KEY=left ;;
                *) KEY=esc ;;
            esac ;;
        *) KEY=$(cat "$KEYFILE") ;;
    esac
}

# 5. La cible d'une touche dans X-Musee-Keys (« left=GET:/live/annee/2025 q=QUIT »).
target() {
    for pair in $KEYS; do
        [ "${pair%%=*}" = "$1" ] && { echo "${pair#*=}"; return; }
    done
}

# 6. Mode ligne (après « : ») : une phrase pour Kairo, envoyée en POST.
askline() {
    stty icanon echo </dev/tty
    printf '\033[%s;1H\033[2K\033[?25hmusée> ' "$ROWS" >/dev/tty
    IFS= read -r line </dev/tty
    printf '\033[?25l' >/dev/tty
    printf '%s' "$line"
}

# 7. La visite : demander l'écran, l'afficher tel quel, attendre une touche.
METHOD=GET TARGET=/live DATA= KEY= IF= KEYS= INPUT= ETAG= REFRESH=10 IDLE=0
while :; do
    size=$(stty size </dev/tty 2>/dev/null)
    ROWS=${size% *} COLS=${size#* }
    case "$ROWS$COLS" in ''|*[!0-9]*) ROWS=24 COLS=80 ;; esac
    set -- -sS -L -N --max-time 15 -b "$JAR" -c "$JAR" -D "$HEADERS" \
        -H "X-Musee-Cols: $COLS" -H "X-Musee-Lines: $ROWS"
    [ "$CALME" = 1 ] && set -- "$@" -H 'X-Musee-Calme: 1'
    [ -n "$KEY" ] && set -- "$@" -H "X-Musee-Touche: $KEY"
    [ -n "$IF" ] && set -- "$@" -H "X-Musee-If: $IF"
    [ "$METHOD" = POST ] && set -- "$@" --data-urlencode "q=$DATA"  # POST (303 → GET)

    if ! curl "$@" "$BASE$TARGET"; then
        printf '\033[0m\n Connexion perdue.  r : réessayer   q : quitter ' >/dev/tty
        KEYS='r=RETRY q=QUIT'
    elif [ "$(status)" != 204 ]; then          # 204 : rien n'a changé
        KEYS=$(header X-Musee-Keys) INPUT=$(header X-Musee-Input)
        ETAG=$(header X-Musee-Etag) REFRESH=$(header X-Musee-Refresh)
        case "$REFRESH" in ''|*[!0-9]*|0) REFRESH=10 ;; esac
        [ "$REFRESH" -gt 25 ] && REFRESH=25    # stty time : 25,5 s au plus
    fi
    IF= KEY=

    # Écran sans touche (au revoir) : on le laisse lire, puis on sort.
    [ -n "$KEYS" ] || { [ "$CALME" = 1 ] || sleep 2; exit 0; }

    while :; do
        readkey "$((REFRESH * 10))"
        if [ -z "$KEY" ]; then                 # rien tapé : rafraîchir
            IDLE=$((IDLE + REFRESH))
            if [ "$IDLE" -ge 120 ]; then METHOD=GET TARGET=/live/au-revoir; else IF=$ETAG; fi
            break
        fi
        IDLE=0
        if [ "$KEY" = : ] || [ "$KEY" = / ]; then
            [ -n "$INPUT" ] && { DATA=$(askline) METHOD=POST TARGET=$INPUT; break; }
            continue
        fi
        case $(target "$KEY") in
            QUIT) exit 0 ;;
            RETRY) break ;;                    # rejoue la dernière requête
            GET:*|POST:*) t=$(target "$KEY"); METHOD=${t%%:*} TARGET=${t#*:} DATA=; break ;;
        esac                                   # touche inconnue ici : on attend
    done
done
