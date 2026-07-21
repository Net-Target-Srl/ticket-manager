# Ticket Manager

> **Sistema di gestione ticket per supporto IT**

Un'applicazione web completa per la gestione dei ticket di supporto, sviluppata in PHP, MySQL, HTML, CSS e JavaScript. Supporta l'apertura di ticket tramite form web e email (IMAP/SMTP), con gestione utenti a tre livelli: **cliente**, **staff** e **amministratore**.

---

## 🚀 Caratteristiche Principali

### ✅ Gestione Utenti
- **Ruoli**: Amministratore, Staff, Cliente
- **Autenticazione**: Custom (email/password) + OAuth Microsoft
- **Gestione profili**: Creazione, modifica, eliminazione utenti
- **Limitazione accessi**: Lo staff può essere limitato a specifiche categorie

### ✅ Gestione Ticket
- **Apertura ticket**: Tramite form web o email
- **Categorie e Priorità**: Organizzazione flessibile
- **Stati**: Aperto, In attesa, Risolto, Chiuso
- **Assegnazione**: Assegna ticket a membri dello staff
- **Messaggi**: Scambio messaggi tra clienti e staff
- **Allegati**: Supporto per file allegati (fino a 10MB configurabile)

### ✅ Gestione Email
- **IMAP**: Monitoraggio automatico della casella email
- **SMTP**: Invio notifiche e risposte
- **Threading**: Raggruppamento automatico delle email per ticket
- **Allegati via email**: Supporto per allegati nelle email

### ✅ Sicurezza
- **CSRF Protection**: Token univoci per ogni form
- **Sanitizzazione input**: Protezione da XSS e SQL Injection
- **Password Hashing**: BCrypt per la memorizzazione sicura
- **reCAPTCHA**: Integrazione opzionale (v2 o v3)
- **Rate Limiting**: Protezione da attacchi brute force
- **Sessioni sicure**: Regenerazione ID sessione dopo login

### ✅ Interfaccia
- **Responsive**: Adatta a desktop, tablet e mobile
- **Bootstrap 5**: Framework CSS/JS moderno
- **Design intuitivo**: Pannelli separati per ogni ruolo

---

## 📦 Requisiti

### Server
- **PHP**: 8.0 o superiore
- **MySQL**: 5.7 o superiore
- **Web Server**: Apache (consigliato) o Nginx
- **Estensioni PHP**:
  - PDO MySQL
  - IMAP
  - OpenSSL
  - GD (per gestione immagini)
  - cURL (per OAuth)

### Hosting
- Supporto a **cronjob** (per il monitoraggio email)
- Spazio sufficiente per gli allegati

---

## 🛠️ Installazione

### 1. Scarica e carica i file
```bash
# Clona il repository o scarica i file
cd /path/to/your/webserver
git clone https://github.com/Net-Target-Srl/ticket-manager.git
```

### 2. Configura il database
1. Crea un database MySQL:
```sql
CREATE DATABASE ticket_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Importa lo schema:
```bash
mysql -u username -p ticket_manager < database/ticket_manager.sql
```

### 3. Configura l'applicazione
1. Copia il file di esempio:
```bash
cp config.example.php config.php
```

2. Modifica `config.php` con le tue configurazioni:
```php
// Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'ticket_manager');
define('DB_USER', 'username');
define('DB_PASS', 'password');

// Sito
define('SITE_NAME', 'Ticket Manager');
define('SITE_URL', 'https://tuaazienda.it/ticket-manager');
define('SITE_EMAIL', 'supporto@tuaazienda.it');

// Email (SMTP)
define('SMTP_HOST', 'smtp.tuaazienda.it');
define('SMTP_PORT', 587);
define('SMTP_USER', 'supporto@tuaazienda.it');
define('SMTP_PASS', 'password');
define('SMTP_ENCRYPTION', 'tls');

// Email (IMAP)
define('IMAP_HOST', '{imap.tuaazienda.it:993/imap/ssl}INBOX');
define('IMAP_USER', 'supporto@tuaazienda.it');
define('IMAP_PASS', 'password');

// Cronjob
define('CRON_KEY', 'una_chiave_segreta_univoca');

// reCAPTCHA (opzionale)
define('RECAPTCHA_ENABLED', true);
define('RECAPTCHA_SITE_KEY', 'tua_site_key');
define('RECAPTCHA_SECRET_KEY', 'tua_secret_key');
define('RECAPTCHA_VERSION', 'v3');

// OAuth Microsoft (opzionale)
define('OAUTH_MICROSOFT_ENABLED', true);
define('OAUTH_MICROSOFT_CLIENT_ID', 'tua_client_id');
define('OAUTH_MICROSOFT_CLIENT_SECRET', 'tua_client_secret');
define('OAUTH_MICROSOFT_TENANT_ID', 'common');
```

### 4. Configura le permessi
```bash
# Imposta i permessi per la cartella uploads
chmod -R 755 uploads/
chown -R www-data:www-data uploads/  # Su Apache
```

### 5. Configura il cronjob
Imposta un cronjob per monitorare le email ogni 5-10 minuti:
```bash
# Ogni 5 minuti
*/5 * * * * wget -q -O - https://tuaazienda.it/ticket-manager/email/fetch_emails.php?cron_key=una_chiave_segreta_univoca >/dev/null 2>&1

# Oppure con curl
*/5 * * * * curl -s "https://tuaazienda.it/ticket-manager/email/fetch_emails.php?cron_key=una_chiave_segreta_univoca" >/dev/null 2>&1
```

### 6. Configura OAuth Microsoft (opzionale)
1. Vai su [Azure Portal](https://portal.azure.com/)
2. Crea una nuova **App Registration**
3. Imposta il **Redirect URI**: `https://tuaazienda.it/ticket-manager/auth/oauth_callback.php`
4. Copia **Client ID** e **Client Secret** in `config.php`
5. Abilita l'opzione in **Impostazioni > OAuth Microsoft**

### 7. Configura reCAPTCHA (opzionale)
1. Vai su [Google reCAPTCHA](https://www.google.com/recaptcha/admin)
2. Registra un nuovo sito
3. Copia **Site Key** e **Secret Key** in `config.php`
4. Abilita l'opzione in **Impostazioni > reCAPTCHA**

---

## 🌐 Accesso

Dopo l'installazione:
- **Admin**: Accedi con le credenziali che hai creato
- **Staff**: Crea utenti staff dal pannello admin
- **Clienti**: Possono registrarsi o essere creati dall'admin

### URL principali
- **Login**: `/login`
- **Pannello Admin**: `/admin/dashboard`
- **Pannello Staff**: `/staff/dashboard`
- **Pannello Cliente**: `/client/dashboard`
- **Nuovo Ticket**: `/client/ticket/open`

---

## 📂 Struttura del Progetto

```
ticket-manager/
├── /assets/              # CSS, JS, immagini
│   ├── /css/
│   │   └── style.css    # Stili custom
│   └── /js/
│       └── app.js       # JavaScript custom
│
├── /includes/            # File PHP condivisi
│   ├── config.php        # Configurazione
│   ├── database.php      # Connessione DB
│   ├── security.php      # Funzioni sicurezza
│   ├── auth.php          # Autenticazione
│   ├── functions.php     # Funzioni generiche
│   ├── mail.php          # Gestione email
│   └── /layout/          # Template (header, footer, sidebar)
│
├── /uploads/             # Allegati (protetto)
│   └── /attachments/
│
├── /admin/              # Pannello Amministratore
│   ├── dashboard.php     # Dashboard
│   ├── users.php         # Gestione utenti
│   ├── categories.php    # Gestione categorie
│   └── settings.php      # Impostazioni
│
├── /staff/              # Pannello Staff
│   ├── dashboard.php     # Dashboard
│   ├── tickets.php       # Lista ticket
│   └── ticket_view.php   # Dettaglio ticket
│
├── /client/             # Pannello Cliente
│   ├── dashboard.php     # Lista ticket
│   ├── ticket_open.php   # Nuovo ticket
│   └── ticket_view.php   # Dettaglio ticket
│
├── /auth/               # Autenticazione
│   ├── login.php         # Login
│   ├── register.php      # Registrazione
│   ├── logout.php        # Logout
│   └── oauth_callback.php # Callback OAuth
│
├── /email/              # Gestione email
│   └── fetch_emails.php  # Script per cronjob
│
├── index.php            # Entry point
├── config.php           # Configurazione (da copiare da config.example.php)
├── config.example.php   # Esempio configurazione
├── .htaccess            # Regole Apache
└── README.md            # Questo file
```

---

## 🔧 Configurazione Avanzata

### Personalizzazione Template
- Modifica i file in `/assets/css/` per lo stile
- Modifica i file in `/assets/js/` per il comportamento
- Usa Bootstrap 5 per componenti aggiuntivi

### Aggiunta di Nuove Categorie
1. Vai su **Pannello Admin > Categorie**
2. Clicca su **Nuova Categoria**
3. Inserisci nome e descrizione
4. Assegna la categoria allo staff se necessario

### Limitazione Staff a Categorie
1. Vai su **Pannello Admin > Utenti**
2. Modifica un utente staff
3. Seleziona le categorie a cui può accedere

---

## 🛡️ Sicurezza

### Misure di Sicurezza Implementate
- ✅ **CSRF Protection**: Token univoci per ogni form
- ✅ **SQL Injection**: Prepared statements con PDO
- ✅ **XSS Protection**: Sanitizzazione output con `htmlspecialchars`
- ✅ **Password Hashing**: BCrypt per memorizzazione sicura
- ✅ **Session Security**: Regenerazione ID sessione
- ✅ **Rate Limiting**: Protezione login brute force
- ✅ **File Upload**: Controllo estensioni e dimensione
- ✅ **HTTPS**: Consigliato (gestito da reverse-proxy)

### Consigli per la Sicurezza
1. **HTTPS**: Usa sempre HTTPS in produzione
2. **Password**: Usa password complesse per l'admin
3. **Cron Key**: Cambia la chiave cron in `config.php`
4. **Permessi**: Imposta permessi 755 per le cartelle
5. **Backup**: Esegui backup regolari del database
6. **Aggiornamenti**: Mantieni aggiornato il server

---

## 🐛 Risoluzione Problemi

### Problemi Comuni

#### 1. Errore connessione database
- **Causa**: Credenziali database errate
- **Soluzione**: Controlla `config.php` e verifica le credenziali MySQL

#### 2. Email non ricevute
- **Causa**: Configurazione IMAP errata
- **Soluzione**: Verifica `IMAP_HOST`, `IMAP_USER`, `IMAP_PASS` in `config.php`

#### 3. Email non inviate
- **Causa**: Configurazione SMTP errata
- **Soluzione**: Verifica `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS` in `config.php`

#### 4. Cronjob non funziona
- **Causa**: Chiave cron errata o URL sbagliato
- **Soluzione**: Verifica che la chiave in `config.php` corrisponda a quella nel cronjob

#### 5. OAuth non funziona
- **Causa**: Credenziali OAuth errate
- **Soluzione**: Verifica le credenziali in Azure Portal e in `config.php`

#### 6. reCAPTCHA non funziona
- **Causa**: Chiavi reCAPTCHA errate
- **Soluzione**: Verifica le chiavi in Google reCAPTCHA e in `config.php`

---

## 📞 Supporto

Per problemi o domande:
- Controlla la sezione **Risoluzione Problemi**
- Verifica i log del server (`error.log`)
- Contatta lo sviluppatore

---

## 📄 Licenza

Questo software è sviluppato da **Net-Target Srl** per uso interno.

---

## 🏷️ Versione

**1.0.0** - Versione iniziale

---

## 📝 Changelog

### 1.0.0 (2024-XX-XX)
- Prima versione completa
- Gestione ticket via web ed email
- Autenticazione custom + OAuth Microsoft
- Pannelli separati per admin, staff e clienti
- Gestione categorie e priorità
- Supporto allegati
- reCAPTCHA opzionale
- Cronjob per monitoraggio email
