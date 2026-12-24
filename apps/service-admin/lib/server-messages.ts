/**
 * Mesajele venite din backend (erori, rânduri de import) sunt în română.
 * Aici stau traducerile lor: [română, maghiară, engleză].
 * `%s` / `%d` țin locul valorilor, în aceeași ordine în toate limbile.
 * Fișierul este identic în ambele aplicații; testul ServerMessageTranslationTest
 * verifică atât asta, cât și că niciun mesaj din backend nu lipsește.
 */
const MESSAGES: ReadonlyArray<readonly [ro: string, hu: string, en: string]> = [
  [
    'Date invalide',
    'Hibás vagy hiányzó adat',
    'Invalid or missing data',
  ],
  [
    'Acces interzis',
    'Ehhez nincs jogosultsága',
    'Access denied',
  ],
  [
    'Resursa nu a fost găsită',
    'A keresett adat nem található',
    'Not found',
  ],
  [
    'Conflict de stare',
    'A művelet ebben az állapotban nem végezhető el',
    'This action is not possible in the current state',
  ],
  [
    'Eroare internă',
    'Belső hiba történt. Próbálja újra később.',
    'Internal error. Please try again later.',
  ],
  [
    'Cerere invalidă',
    'Érvénytelen kérés',
    'Invalid request',
  ],
  [
    'Prea multe încercări. Așteptați câteva minute și încercați din nou.',
    'Túl sok próbálkozás. Várjon néhány percet, és próbálja újra.',
    'Too many attempts. Wait a few minutes and try again.',
  ],
  [
    'Conexiune indisponibilă. Verificați internetul.',
    'Nincs kapcsolat. Ellenőrizze az internetet.',
    'No connection. Check your internet.',
  ],
  [
    'Conexiune indisponibilă.',
    'Nincs kapcsolat.',
    'No connection.',
  ],
  [
    'Email sau parolă incorecte.',
    'Hibás e-mail-cím vagy jelszó.',
    'Incorrect email or password.',
  ],
  [
    'Este necesară verificarea în doi factori.',
    'Kétlépcsős ellenőrzés szükséges.',
    'Two-factor verification is required.',
  ],
  [
    'Contul de service trebuie să activeze 2FA înainte de a folosi portalul.',
    'A portál használata előtt be kell kapcsolni a kétlépcsős belépést.',
    'Turn on two-factor sign-in before using the portal.',
  ],
  [
    'Cod TOTP invalid sau expirat.',
    'Hibás vagy lejárt ellenőrző kód.',
    'Invalid or expired verification code.',
  ],
  [
    'Cod TOTP sau cod de rezervă invalid.',
    'Hibás ellenőrző vagy tartalékkód.',
    'Invalid verification or recovery code.',
  ],
  [
    'Parola introdusă nu este corectă.',
    'A megadott jelszó hibás.',
    'The password is not correct.',
  ],
  [
    'Acest email este deja în evidența service-ului, dar fără un vehicul activ. Contactați service-ul pentru activarea contului.',
    'Ez az e-mail-cím már szerepel a szerviznél, de nincs hozzá aktív autó. A fiók aktiválásához keresse a szervizt.',
    'This email is already in the workshop\'s records, but without an active car. Contact the workshop to activate the account.',
  ],
  [
    'Acest email este deja în evidența service-ului. Cereți service-ului un cod de activare pentru vehicul (nu se poate revendica doar cu numărul de înmatriculare).',
    'Ez az e-mail-cím már szerepel a szerviznél. Kérjen aktiváló kódot a szerviztől, a rendszám önmagában nem elég.',
    'This email is already in the workshop\'s records. Ask the workshop for an activation code; the plate number alone is not enough.',
  ],
  [
    'Acest email este deja în evidența service-ului. Introduceți numărul de înmatriculare al mașinii pentru a activa contul.',
    'Ez az e-mail-cím már szerepel a szerviznél. A fiók aktiválásához írja be az autó rendszámát.',
    'This email is already in the workshop\'s records. Enter the car\'s plate number to activate the account.',
  ],
  [
    'Numărul de înmatriculare nu corespunde evidenței service-ului.',
    'A rendszám nem egyezik a szerviz nyilvántartásával.',
    'The plate number does not match the workshop\'s records.',
  ],
  [
    'Există deja un cont cu acest email.',
    'Ezzel az e-mail-címmel már van fiók.',
    'An account with this email already exists.',
  ],
  [
    'Email invalid.',
    'Érvénytelen e-mail-cím.',
    'Invalid email.',
  ],
  [
    'Emailul este obligatoriu.',
    'Az e-mail-cím kötelező.',
    'Email is required.',
  ],
  [
    'Parola este obligatorie.',
    'A jelszó kötelező.',
    'Password is required.',
  ],
  [
    'Parola trebuie să aibă minim 8 caractere.',
    'A jelszó legalább 8 karakter legyen.',
    'The password must be at least 8 characters.',
  ],
  [
    'Trebuie să acceptați prelucrarea datelor.',
    'El kell fogadnia az adatkezelést.',
    'You must accept the data processing.',
  ],
  [
    'Cod de activare invalid sau expirat.',
    'Érvénytelen vagy lejárt aktiváló kód.',
    'Invalid or expired activation code.',
  ],
  [
    'Codul de activare este obligatoriu.',
    'Írja be az aktiváló kódot.',
    'Enter the activation code.',
  ],
  [
    'VIN-ul este obligatoriu.',
    'Az alvázszám kötelező.',
    'The VIN is required.',
  ],
  [
    'VIN-ul trebuie să aibă exact 17 caractere.',
    'Az alvázszám pontosan 17 karakter legyen.',
    'The VIN must be exactly 17 characters.',
  ],
  [
    'VIN-ul conține caractere nepermise.',
    'Az alvázszám nem megengedett karaktert tartalmaz.',
    'The VIN contains invalid characters.',
  ],
  [
    'VIN-ul nu poate conține caracterul „%s”.',
    'Az alvázszámban nem lehet „%s” karakter.',
    'The VIN cannot contain the character “%s”.',
  ],
  [
    'Există deja un vehicul înregistrat cu acest VIN. Dacă vehiculul vă aparține, contactați service-ul.',
    'Ezzel az alvázszámmal már van felvett autó. Ha az Öné, keresse a szervizt.',
    'A car with this VIN is already registered. If it is yours, contact the workshop.',
  ],
  [
    'Numărul de înmatriculare este obligatoriu.',
    'A rendszám kötelező.',
    'The plate number is required.',
  ],
  [
    'Vehicul invalid.',
    'Érvénytelen autó.',
    'Invalid car.',
  ],
  [
    'An invalid.',
    'Érvénytelen év.',
    'Invalid year.',
  ],
  [
    'Anul este obligatoriu.',
    'Az év kötelező.',
    'The year is required.',
  ],
  [
    'Data expirării este obligatorie.',
    'A lejárat dátuma kötelező.',
    'The expiry date is required.',
  ],
  [
    'Data expirării trebuie să fie ulterioară datei de început.',
    'A lejárat a kezdő dátum után legyen.',
    'The expiry date must be after the start date.',
  ],
  [
    'Dată invalidă.',
    'Érvénytelen dátum.',
    'Invalid date.',
  ],
  [
    'Dată invalidă (format așteptat: AAAA-LL-ZZ).',
    'Érvénytelen dátum (minta: 2026-12-31).',
    'Invalid date (expected: 2026-12-31).',
  ],
  [
    'Dată invalidă (format: AAAA-LL-ZZ).',
    'Érvénytelen dátum (minta: 2026-12-31).',
    'Invalid date (expected: 2026-12-31).',
  ],
  [
    'Descrie simptomul sau problema.',
    'Írja le a hibát vagy a tünetet.',
    'Describe the symptom or problem.',
  ],
  [
    'Descrieți problema.',
    'Írja le a problémát.',
    'Describe the problem.',
  ],
  [
    'Descrierea e prea scurtă (min. 10 caractere).',
    'A leírás túl rövid (legalább 10 karakter).',
    'The description is too short (at least 10 characters).',
  ],
  [
    'Detaliați solicitarea.',
    'Részletezze a kérést.',
    'Give more details about the request.',
  ],
  [
    'Document invalid.',
    'Érvénytelen irat.',
    'Invalid document.',
  ],
  [
    'Document inexistent.',
    'Az irat nem található.',
    'Document not found.',
  ],
  [
    'Identificator de document invalid.',
    'Érvénytelen irat.',
    'Invalid document.',
  ],
  [
    'Documentul nu este disponibil (scanare în curs sau respins).',
    'Az irat nem elérhető (vírusellenőrzés alatt áll, vagy elutasítva).',
    'The document is not available (being scanned or rejected).',
  ],
  [
    'Documentul nu este disponibil (în curs de scanare sau respins).',
    'Az irat nem elérhető (vírusellenőrzés alatt áll, vagy elutasítva).',
    'The document is not available (being scanned or rejected).',
  ],
  [
    'Doar un administrator poate valida o scadență.',
    'Lejáratot csak a szerviz hagyhat jóvá.',
    'Only the workshop can validate a deadline.',
  ],
  [
    'Doar o înregistrare publicată poate fi corectată.',
    'Csak közzétett bejegyzés helyesbíthető.',
    'Only a published record can be corrected.',
  ],
  [
    'Kilometraj nerealist.',
    'Irreális kilométeróra-állás.',
    'Unrealistic mileage.',
  ],
  [
    'Kilometraj neverosimil.',
    'Irreális kilométeróra-állás.',
    'Unrealistic mileage.',
  ],
  [
    'Kilometrajul nu poate fi negativ.',
    'A kilométeróra-állás nem lehet negatív.',
    'Mileage cannot be negative.',
  ],
  [
    'Locația este obligatorie.',
    'A helyszín kötelező.',
    'The location is required.',
  ],
  [
    'Manopera nu poate fi negativă.',
    'A munkadíj nem lehet negatív.',
    'Labour cannot be negative.',
  ],
  [
    'Mesajul nu poate fi gol.',
    'Az üzenet nem lehet üres.',
    'The message cannot be empty.',
  ],
  [
    'Mesajul ofertei este obligatoriu.',
    'Az ajánlat szövege kötelező.',
    'The offer message is required.',
  ],
  [
    'Metodă de contact invalidă.',
    'Érvénytelen elérhetőségi mód.',
    'Invalid contact method.',
  ],
  [
    'Motivul corecției este obligatoriu.',
    'A helyesbítés oka kötelező.',
    'The reason for the correction is required.',
  ],
  [
    'Numărul de telefon este obligatoriu.',
    'A telefonszám kötelező.',
    'The phone number is required.',
  ],
  [
    'Stare invalidă.',
    'Érvénytelen állapot.',
    'Invalid status.',
  ],
  [
    'Starea este obligatorie.',
    'Az állapot kötelező.',
    'The status is required.',
  ],
  [
    'Subiectul este obligatoriu.',
    'A tárgy kötelező.',
    'The subject is required.',
  ],
  [
    'Suma este obligatorie.',
    'Az összeg kötelező.',
    'The amount is required.',
  ],
  [
    'Suma nu poate fi negativă.',
    'Az összeg nem lehet negatív.',
    'The amount cannot be negative.',
  ],
  [
    'Suma plătită trebuie să fie pozitivă.',
    'A befizetett összeg legyen nagyobb nullánál.',
    'The amount paid must be positive.',
  ],
  [
    'Suma nu poate fi mai mică decât totalul deja plătit (%s RON).',
    'Az összeg nem lehet kevesebb, mint amennyi már be van fizetve (%s RON).',
    'The amount cannot be less than what is already paid (%s RON).',
  ],
  [
    'Sumă invalidă.',
    'Érvénytelen összeg.',
    'Invalid amount.',
  ],
  [
    'Taxa este deja plătită integral.',
    'Ez már teljesen be van fizetve.',
    'This is already paid in full.',
  ],
  [
    'Totalul nu poate fi negativ.',
    'A végösszeg nem lehet negatív.',
    'The total cannot be negative.',
  ],
  [
    'Tip de mobilitate invalid.',
    'Érvénytelen mobilitási típus.',
    'Invalid mobility type.',
  ],
  [
    'Tip de scadență invalid.',
    'Érvénytelen lejárattípus.',
    'Invalid deadline type.',
  ],
  [
    'Tip de taxă invalid.',
    'Érvénytelen adótípus.',
    'Invalid tax type.',
  ],
  [
    'Tipul scadenței este obligatoriu.',
    'A lejárat típusa kötelező.',
    'The deadline type is required.',
  ],
  [
    'Valoare invalidă pentru mobilitate.',
    'Érvénytelen érték a mozgásképességnél.',
    'Invalid value for mobility.',
  ],
  [
    'Valoare invalidă pentru siguranță.',
    'Érvénytelen érték a biztonságnál.',
    'Invalid value for safety.',
  ],
  [
    'O taxă plătită nu mai poate fi modificată — cereți service-ului o corecție.',
    'Befizetett tétel nem módosítható. Kérjen helyesbítést a szerviztől.',
    'A paid item cannot be changed. Ask the workshop for a correction.',
  ],
  [
    'O taxă plătită nu poate fi ștearsă — cereți service-ului o corecție.',
    'Befizetett tétel nem törölhető. Kérjen helyesbítést a szerviztől.',
    'A paid item cannot be deleted. Ask the workshop for a correction.',
  ],
  [
    'Cererea nu mai poate fi anulată.',
    'A kérés már nem vonható vissza.',
    'The request can no longer be cancelled.',
  ],
  [
    'Solicitarea nu mai poate fi anulată.',
    'A kérés már nem vonható vissza.',
    'The request can no longer be cancelled.',
  ],
  [
    'Niciun fișier încărcat.',
    'Nincs feltöltött fájl.',
    'No file uploaded.',
  ],
  [
    'Încărcare eșuată.',
    'A feltöltés nem sikerült.',
    'Upload failed.',
  ],
  [
    'Tip de fișier nepermis. Acceptăm imagini (JPG, PNG, WEBP) și PDF.',
    'Nem megengedett fájltípus. Kép (JPG, PNG, WEBP) vagy PDF tölthető fel.',
    'File type not allowed. Images (JPG, PNG, WEBP) and PDF are accepted.',
  ],
  [
    'Extensia fișierului nu corespunde conținutului.',
    'A fájl kiterjesztése nem felel meg a tartalmának.',
    'The file extension does not match its content.',
  ],
  [
    'Fișierul depășește limita de %d MB.',
    'A fájl nagyobb a megengedett %d MB-nál.',
    'The file is larger than the %d MB limit.',
  ],
  [
    'Canal necunoscut — folosiți "whatsapp" sau "email".',
    'Ismeretlen csatorna. WhatsApp vagy e-mail választható.',
    'Unknown channel. Use WhatsApp or email.',
  ],
  [
    'Canalul trimiterii manuale este obligatoriu.',
    'Adja meg, milyen csatornán küldte el.',
    'Enter the channel you used to send it.',
  ],
  [
    'Câmpul „value" este obligatoriu.',
    'Az érték megadása kötelező.',
    'The value is required.',
  ],
  [
    'Înregistrarea este deja publicată.',
    'A bejegyzés már közzé van téve.',
    'The record is already published.',
  ],
  [
    'Completați câmpurile obligatorii înainte de publicare: %s.',
    'Közzététel előtt töltse ki: %s.',
    'Fill in before publishing: %s.',
  ],
  [
    'Nu se pot atașa documente la o înregistrare publicată. Creați o corecție.',
    'Közzétett bejegyzéshez nem csatolható irat. Készítsen helyesbítést.',
    'Documents cannot be attached to a published record. Create a correction.',
  ],
  [
    'O înregistrare publicată nu poate fi modificată. Creați o corecție.',
    'Közzétett bejegyzés nem módosítható. Készítsen helyesbítést.',
    'A published record cannot be changed. Create a correction.',
  ],
  [
    'Încărcați un fișier .xls, .xlsx sau .csv.',
    'Töltsön fel .xls, .xlsx vagy .csv fájlt.',
    'Upload an .xls, .xlsx or .csv file.',
  ],
  [
    'Fișier prea mare (max. 10 MB).',
    'A fájl túl nagy (legfeljebb 10 MB).',
    'The file is too large (max. 10 MB).',
  ],
  [
    'Tabelul este gol.',
    'A táblázat üres.',
    'The table is empty.',
  ],
  [
    'Fișierul CSV nu poate fi citit.',
    'A CSV-fájl nem olvasható.',
    'The CSV file cannot be read.',
  ],
  [
    'Fișierul XLS este corupt sau trunchiat — nu a putut fi citit.',
    'Az XLS-fájl sérült vagy csonka, nem olvasható.',
    'The XLS file is damaged or incomplete and cannot be read.',
  ],
  [
    'Fișierul XLS este trunchiat (tabelul de șiruri incomplet).',
    'Az XLS-fájl csonka, hiányzik belőle szöveg.',
    'The XLS file is incomplete (text is missing).',
  ],
  [
    'Fișierul XLS nu conține nicio foaie.',
    'Az XLS-fájlban nincs munkalap.',
    'The XLS file has no sheets.',
  ],
  [
    'Fișierul nu conține un registru Excel (Workbook).',
    'A fájl nem tartalmaz Excel-munkafüzetet.',
    'The file does not contain an Excel workbook.',
  ],
  [
    'Fișierul nu este un XLS valid (container corupt).',
    'A fájl nem érvényes XLS (sérült).',
    'The file is not a valid XLS (damaged).',
  ],
  [
    'Fișierul nu este un XLSX valid (arhivă coruptă).',
    'A fájl nem érvényes XLSX (sérült).',
    'The file is not a valid XLSX (damaged).',
  ],
  [
    'Fișierul nu este un XLSX valid (foaie ilizibilă).',
    'A fájl nem érvényes XLSX (a munkalap nem olvasható).',
    'The file is not a valid XLSX (unreadable sheet).',
  ],
  [
    'XLSX fără nicio foaie de calcul.',
    'Az XLSX-fájlban nincs munkalap.',
    'The XLSX file has no sheets.',
  ],
  [
    'Antet incomplet — coloana VIN este obligatorie (plus: dată, kilometraj, lucrare, descriere, piese, manoperă, total, garanție, număr comandă).',
    'Hiányos fejléc: a VIN oszlop kötelező (mellette: dátum, kilométer, munka, leírás, alkatrész, munkadíj, végösszeg, garancia, munkalapszám).',
    'Incomplete header: the VIN column is required (plus: date, mileage, work, description, parts, labour, total, warranty, order number).',
  ],
  [
    'Antet incomplet — sunt necesare coloanele: denumire alertă, data alertei, nr. înmatriculare.',
    'Hiányos fejléc: kell a figyelmeztetés neve, a dátuma és a rendszám oszlop.',
    'Incomplete header: alert name, alert date and plate number columns are required.',
  ],
  [
    'Antet incomplet — sunt necesare coloanele: proprietar, număr înmatriculare, VIN (opțional: marcă, model, telefon, email).',
    'Hiányos fejléc: kell a tulajdonos, a rendszám és a VIN oszlop (nem kötelező: márka, modell, telefon, e-mail).',
    'Incomplete header: owner, plate number and VIN columns are required (optional: make, model, phone, email).',
  ],
  [
    'Proprietarul, numărul de înmatriculare și VIN-ul sunt obligatorii.',
    'A tulajdonos, a rendszám és az alvázszám kötelező.',
    'Owner, plate number and VIN are required.',
  ],
  [
    'Număr de înmatriculare nevalid: „%s".',
    'Érvénytelen rendszám: „%s”.',
    'Invalid plate number: “%s”.',
  ],
  [
    'Emailul „%s" aparține unui cont de serviciu (admin) — rândul a fost sărit.',
    'A(z) „%s” e-mail-cím szervizes fiókhoz tartozik, ezért a sor kimaradt.',
    'The email “%s” belongs to a workshop account, so the row was skipped.',
  ],
  [
    'Conflict: vehiculul %s are deja alt proprietar activ (%s). Rândul a fost sărit — rezolvați manual.',
    'Ütközés: a(z) %s autónak már más aktív tulajdonosa van (%s). A sor kimaradt, rendezze kézzel.',
    'Conflict: car %s already has another active owner (%s). The row was skipped; resolve it by hand.',
  ],
  [
    'fără nume',
    'név nélkül',
    'no name',
  ],
  [
    'Emailul „%s" are deja un cont neconfirmat. Vehiculul %s a fost înregistrat fără proprietar — emiteți clientului un cod de activare.',
    'A(z) „%s” e-mail-címhez már van igazolatlan fiók. A(z) %s autó tulajdonos nélkül bekerült. Adjon az ügyfélnek aktiváló kódot.',
    'The email “%s” already has an unconfirmed account. Car %s was added without an owner. Give the customer an activation code.',
  ],
  [
    'Vehiculul cu VIN %s nu există — importați întâi clienții și vehiculele.',
    'A(z) %s alvázszámú autó nincs a rendszerben. Előbb az ügyfeleket és az autókat importálja.',
    'There is no car with VIN %s. Import the customers and cars first.',
  ],
  [
    'Rând fără conținut: completați cel puțin data și lucrarea.',
    'Üres sor: legalább a dátumot és a munkát töltse ki.',
    'Empty row: fill in at least the date and the work.',
  ],
  [
    'Dată invalidă: „%s" (folosiți zz.ll.aaaa sau aaaa-ll-zz).',
    'Érvénytelen dátum: „%s” (minta: 31.12.2026 vagy 2026-12-31).',
    'Invalid date: “%s” (use 31.12.2026 or 2026-12-31).',
  ],
  [
    'Sumă invalidă: „%s".',
    'Érvénytelen összeg: „%s”.',
    'Invalid amount: “%s”.',
  ],
  [
    'Kilometraj invalid: „%s".',
    'Érvénytelen kilométeróra-állás: „%s”.',
    'Invalid mileage: “%s”.',
  ],
  [
    'Data alertei lipsește sau e nevalidă: „%s".',
    'A figyelmeztetés dátuma hiányzik vagy hibás: „%s”.',
    'The alert date is missing or invalid: “%s”.',
  ],
  [
    'Numărul „%s" aparține mai multor vehicule active — clarificați evidența înainte de import.',
    'A(z) „%s” rendszám több aktív autónál is szerepel. Import előtt tisztázza.',
    'Plate “%s” belongs to several active cars. Sort this out before importing.',
  ],
  [
    'Vehiculul „%s" nu există în evidență — importați întâi lista de parteneri.',
    'A(z) „%s” autó nincs a rendszerben. Előbb a partnerlistát importálja.',
    'Car “%s” is not in the records. Import the partner list first.',
  ],
  [
    'Clientul nu are un cont activ cu parolă.',
    'Az ügyfélnek nincs aktív, jelszavas fiókja.',
    'The customer has no active account with a password.',
  ],
  [
    'Clientul nu are un număr de telefon în evidență. Verificați-l personal.',
    'Az ügyfélhez nincs rögzített telefonszám. Személyesen győződjön meg róla, hogy ő az.',
    'There is no phone number on file for this customer. Check their identity in person.',
  ],
  [
    'Nu vă puteți emite singur un cod. Cereți altui administrator.',
    'Saját magának nem adhat kódot. Kérje meg egy másik admint.',
    'You cannot issue a code for yourself. Ask another administrator.',
  ],
  [
    'Activați întâi verificarea în doi pași pe contul dumneavoastră.',
    'Előbb kapcsolja be a kétlépcsős azonosítást a saját fiókján.',
    'First turn on two-step verification on your own account.',
  ],
  [
    'Cod greșit sau deja folosit. Așteptați următorul cod din aplicație.',
    'Hibás vagy már felhasznált kód. Várja meg a következő kódot az alkalmazásban.',
    'Wrong or already used code. Wait for the next code in the app.',
  ],
  [
    'Alegeți cum ați verificat identitatea.',
    'Válassza ki, hogyan győződött meg róla, hogy ő az.',
    'Choose how you checked their identity.',
  ],
  [
    'Cod greșit sau expirat. După 5 încercări greșite trebuie cerut un cod nou.',
    'Hibás vagy lejárt kód. 5 hibás próbálkozás után új kódot kell kérni.',
    'Wrong or expired code. After 5 wrong attempts you need a new code.',
  ],
  [
    'Parola este prea lungă.',
    'A jelszó túl hosszú.',
    'The password is too long.',
  ],
];

const escape = (s: string) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
const EXACT = new Map(MESSAGES.map((m) => [m[0], m]));
const TEMPLATES = MESSAGES.filter((m) => /%[sd]/.test(m[0])).map((m) => ({
  m,
  re: new RegExp(`^${m[0].split(/%[sd]/).map(escape).join('(.*?)')}$`, 's'),
}));

/** Traduce un mesaj din backend; dacă nu e cunoscut, îl lasă în română. */
export function translateServerMessage(text: string): string {
  const locale = typeof window === 'undefined' ? 'ro' : window.localStorage.getItem('bcsc.locale');
  if (locale !== 'hu' && locale !== 'en') return text;
  const column = locale === 'hu' ? 1 : 2;

  const exact = EXACT.get(text);
  if (exact) return exact[column];
  for (const { m, re } of TEMPLATES) {
    const values = re.exec(text)?.slice(1);
    if (values) {
      let i = 0;
      return m[column].replace(/%[sd]/g, () => {
        const value = values[i++] ?? '';
        return EXACT.get(value)?.[column] ?? value;
      });
    }
  }
  return text;
}
