// Rôle : prépare la connexion de démonstration en développement, en attendant le service auth (IMMO-8).
// Crée une paire de clés jetable, met la clé publique dans services/biens/.env (AUTH_JWT_PUBLIC_KEY)
// et un jeton signé dans frontend/.env.local (VITE_JETON_DEMO). La clé privée n'est écrite nulle part.
//
// Usage : npm run jeton-demo            → admin de l'agence (id 1)
//         npm run jeton-demo -- agent   → agent de l'agence (id 7)
//         npm run jeton-demo -- aucun   → retire le jeton : visiteur non connecté
// Ensuite : redémarrer le service biens (il relit son .env) et « npm run dev ».
import { createSign, generateKeyPairSync } from 'node:crypto'
import { existsSync, readFileSync, writeFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'

const ENV_BIENS = fileURLToPath(new URL('../../services/biens/.env', import.meta.url))
const ENV_FRONTEND = fileURLToPath(new URL('../.env.local', import.meta.url))
const UTILISATEURS = { admin: { sub: '1', role: 'admin_agence' }, agent: { sub: '7', role: 'agent' } }
const DUREE_SECONDES = 30 * 24 * 3600

/** Remplace la ligne « NOM=… » du fichier, ou l'ajoute à la fin ; crée le fichier s'il n'existe pas. */
function ecrireVariable(fichier, nom, valeur) {
  const lignes = existsSync(fichier) ? readFileSync(fichier, 'utf8').split(/\r?\n/) : []
  const nouvelle = `${nom}=${valeur}`
  const index = lignes.findIndex((ligne) => ligne.startsWith(`${nom}=`))
  if (index >= 0) lignes[index] = nouvelle
  else lignes.splice(lignes.at(-1) === '' ? lignes.length - 1 : lignes.length, 0, nouvelle)
  writeFileSync(fichier, lignes.join('\n').replace(/\n*$/, '\n'))
}

/** Jeton JWT RS256 signé avec la clé privée jetable. */
function signerJeton(charge, clePrivee) {
  const base64 = (objet) => Buffer.from(JSON.stringify(objet)).toString('base64url')
  const maintenant = Math.floor(Date.now() / 1000)
  const corps = `${base64({ alg: 'RS256', typ: 'JWT' })}.${base64({ ...charge, agence_id: 1, iat: maintenant, exp: maintenant + DUREE_SECONDES })}`
  return `${corps}.${createSign('RSA-SHA256').update(corps).sign(clePrivee).toString('base64url')}`
}

const choix = process.argv[2] ?? 'admin'

if (choix === 'aucun') {
  ecrireVariable(ENV_FRONTEND, 'VITE_JETON_DEMO', '')
  console.log('Jeton retiré : vous êtes un visiteur. Relancez « npm run dev ».')
} else if (!UTILISATEURS[choix]) {
  console.error('Choix inconnu. Utilisez : admin, agent ou aucun.')
  process.exit(1)
} else if (!existsSync(ENV_BIENS)) {
  console.error('services/biens/.env est introuvable : copiez d’abord services/biens/.env.example.')
  process.exit(1)
} else {
  const { publicKey, privateKey } = generateKeyPairSync('rsa', { modulusLength: 2048 })
  const pem = publicKey.export({ type: 'spki', format: 'pem' }).trim().replace(/\n/g, '\\n')
  ecrireVariable(ENV_BIENS, 'AUTH_JWT_PUBLIC_KEY', `"${pem}"`)
  ecrireVariable(ENV_FRONTEND, 'VITE_JETON_DEMO', signerJeton(UTILISATEURS[choix], privateKey))
  console.log(`Connexion de démo prête (${UTILISATEURS[choix].role}, valable 30 jours).`)
  console.log('1. Redémarrez le service biens pour qu’il relise son .env.')
  console.log('2. Relancez « npm run dev » dans frontend.')
}
