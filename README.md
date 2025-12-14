# 🖥️ Spletna Trgovina za Računalnike

Spletna trgovina za prodajo računalnikov in računalniške opreme z naprednimi funkcionalnostmi.

## 📋 Opis Projekta

Celostna e-commerce rešitev za prodajo računalnikov, ki uporabnikom omogoča:

- Pregledovanje in iskanje izdelkov
- Dodajanje izdelkov v košarico
- Oddaja naročil z različnimi plačilnimi metodami
- Spremljanje naročil in prejemanje potrditev

## ✨ Funkcionalnosti

### 👤 **Uporabniške funkcionalnosti:**

- ✅ Registracija in prijava uporabnikov
- ✅ Dvostopenjska avtentikacija (2FA) z Google Authenticator
- ✅ Iskanje in napredni filtri (kategorije, znamke, cena)
- ✅ Sortiranje izdelkov (cena, ime, ocena)
- ✅ Košarica z upravljanjem količine
- ✅ Checkout proces z dostavo
- ✅ PDF račun po naročilu
- ✅ QR koda za naročilo
- ✅ Email obvestila (registracija, naročilo)

### 🔧 **Admin funkcionalnosti:**

- ✅ Admin dashboard s statistiko
- ✅ Dodajanje in urejanje izdelkov
- ✅ Upload slik za izdelke
- ✅ Upravljanje naročil
- ✅ Chart.js grafi (prodaja, top izdelki)
- ✅ Pregled vseh uporabnikov

### 🛠️ **Tehnične funkcionalnosti:**

- ✅ Docker containerizacija
- ✅ MySQL baza podatkov
- ✅ PHP session management
- ✅ Password hashing (bcrypt)
- ✅ SQL injection zaščita (prepared statements)
- ✅ XSS zaščita (htmlspecialchars)
- ✅ TOTP algoritem za 2FA
- ✅ Email sending system
- ✅ PDF generation
- ✅ QR code generation

## 🚀 Tehnologije

- **Backend:** PHP 8.4
- **Database:** MySQL 9.5
- **Frontend:** HTML5, CSS3, JavaScript
- **Charts:** Chart.js 4.4.0
- **Containerization:** Docker, Docker Compose
- **Web Server:** Apache 2.4
- **Admin Tools:** phpMyAdmin

## 📦 Instalacija

### Predpogoji:

- Docker Desktop
- Git (opcijsko)

### Koraki:

1. **Clone repository:**

```bash
git clone <repository-url>
cd projekat
```

2. **Zaženi Docker containere:**

```bash
docker compose up -d
```

3. **Uvozi bazo podatkov:**

- Otvori phpMyAdmin: `http://localhost:8001`
- Uvozi `1765561837993_racunalniki_trgovina.sql`

4. **Konfiguriraj aplikacijo:**

```php
// data/www/config.php
define('DB_HOST', 'podatkovna-baza');
define('DB_NAME', 'racunalniki_trgovina');
define('DB_USER', 'root');
define('DB_PASS', 'superVarnoGeslo');
```

5. **Dostop do aplikacije:**

- **Spletna trgovina:** http://localhost:8000
- **phpMyAdmin:** http://localhost:8001

## 👤 Testni Računi

### Admin račun:

```
Email: admin@racunalniki.si
Geslo: admin123
```

### Testni uporabnik:

Registrirajte nov račun preko `/register.php`

## 📁 Struktura Projekta

```
projekat/
├── docker-compose.yml          # Docker konfiguracija
├── Dockerfile                   # Custom Docker slika
├── data/
│   ├── www/                    # Web root
│   │   ├── admin/              # Admin panel
│   │   │   ├── dashboard.php   # Statistika in grafi
│   │   │   ├── dodaj_izdelek.php
│   │   │   └── ...
│   │   ├── uploads/            # Naložene slike
│   │   ├── logs/               # Email logs
│   │   ├── config.php          # Database konfiguracija
│   │   ├── index.php           # Glavna stran
│   │   ├── products.php        # Izdelki
│   │   ├── kosarica.php        # Košarica
│   │   ├── checkout.php        # Oddaja naročila
│   │   ├── login.php           # Prijava
│   │   ├── register.php        # Registracija
│   │   ├── 2fa_setup.php       # 2FA setup
│   │   ├── 2fa_verify.php      # 2FA verifikacija
│   │   ├── email_helper.php    # Email funkcije
│   │   ├── generate_pdf.php    # PDF generator
│   │   ├── narocilo_potrjeno.php
│   │   └── ...
│   └── mysql/                  # MySQL data (persistent)
```

## 🔐 Varnost

- ✅ Password hashing (bcrypt)
- ✅ SQL injection zaščita (PDO prepared statements)
- ✅ XSS zaščita (htmlspecialchars)
- ✅ CSRF zaščita (session validation)
- ✅ Two-Factor Authentication (TOTP)
- ✅ Session hijacking zaščita
- ✅ Secure file uploads (validation)

## 📊 Baza Podatkov

### Glavne tabele:

- `uporabniki` - Uporabniški računi
- `izdelki` - Produkti
- `kategorije` - Kategorije izdelkov
- `znamke` - Proizvajalci
- `kosarica` - Košarica
- `narocila` - Naročila
- `postavke_narocila` - Izdelki v naročilih
- `statistika` - Podatki za grafe

## 📧 Email Sistem

Email obvestila se pošiljajo ob:

- Registraciji novega uporabnika
- Oddaji naročila (potrditev + PDF račun)

**Development mode:** Emaili se logirajo v `logs/emails.log`

**Production mode:** Uporabi PHP `mail()` funkcijo

## 📈 Admin Dashboard

Dostop: `/admin/dashboard.php`

Funkcionalnosti:

- 📊 Statistika (izdelki, uporabniki, naročila, prodaja)
- 📈 Line chart - Prodaja po dnevih
- 🍩 Doughnut chart - Top 5 izdelkov
- 📋 Zadnjih 10 izdelkov
- ➕ Quick actions (dodaj izdelek, uredi, itd.)

## 🔄 Workflow

### Uporabniški workflow:

1. Registracija → Email potrditev
2. Prijava (opcijsko 2FA)
3. Pregled izdelkov → Filtriranje/Iskanje
4. Dodajanje v košarico
5. Checkout (podatki za dostavo)
6. Potrditev naročila → Email + PDF + QR

### Admin workflow:

1. Prijava (admin račun)
2. Dashboard pregled
3. Dodajanje/urejanje izdelkov
4. Upload slik
5. Upravljanje naročil

## 🛠️ Docker Commands

```bash
# Start
docker compose up -d

# Stop
docker compose down

# Restart
docker compose restart

# Logs
docker compose logs spletni-streznik

# Rebuild
docker compose up -d --build
```

## 📝 TODO / Prihodnje Funkcionalnosti

- [ ] Stripe Payment integracija
- [ ] Admin urejanje izdelkov
- [ ] Wishlist funkcionalnost
- [ ] Product reviews
- [ ] Advanced analytics
- [ ] Email newsletter
- [ ] Multi-language support

## 👨‍💻 Avtor

**Ime Priimek**  
Fakulteta za elektrotehniko, računalništvo in informatiko  
Univerza v Mariboru

## 📄 Licenca

Projekt je narejen za študijske namene.

## 🐛 Znane Težave

- PDF generation uporablja osnovni HTML output (za production uporabi TCPDF)
- Email sending v development mode uporablja file logging
- QR codes uporabljajo Google Charts API (potrebna internetna povezava)

## 📞 Kontakt

Za vprašanja ali težave odprite issue na GitHub-u.

---

**Zadnja posodobitev:** December 2025
