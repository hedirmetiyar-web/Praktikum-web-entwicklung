# Praktikumsverwaltung – Web-App (PHP & MySQL)

**Sommerpraktikum Webentwicklung · Ouerkema-Tech Innovation, Médenine (Tunesien) · 2025**

Web-Anwendung zur Digitalisierung der Praktikumsverwaltung an Hochschulen. Bisher lief der Prozess über Papierformulare, Excel-Dateien und E-Mails – ohne zentrale Datenbasis und ohne Möglichkeit für Studierende, den Stand ihrer Anträge zu verfolgen. Die Anwendung zentralisiert alle Daten und bietet jeder Rolle einen eigenen Bereich.

## Rollen und Funktionen

**Studierende**
- Registrierung (Name, CIN, Abteilung, Klasse, Telefon, E-Mail) und Login
- Praktikumsantrag einreichen (Titel, Zeitraum, Unternehmen)
- Zugriff auf Praktikumsdokumente (Antrag, Zuweisungsschreiben) als PDF
- Übersicht über frühere Praktika

**Praktikumsbeauftragte (Agents)**
- Verwaltung der Studierendenkonten
- Bearbeitung der Anträge: Validierung und Zuweisung zu einem Partnerunternehmen
- Definition der Praktikumszeiträume (Start- und Enddatum)
- Verwaltung der Partnerunternehmen (Name, Gouvernorat, Telefon, Fax)
- Suche nach Studierenden per CIN, Name oder Vorname inkl. Praktikumshistorie

**Administration**
- Alle Funktionen der Praktikumsbeauftragten
- Verwaltung der Konten von Agents und Administratoren
- Verwaltung der Abteilungen

**Dokumentenerzeugung** – automatische Erstellung der Praktikumsdokumente als PDF auf Basis von Word-Vorlagen.

## Technologien

PHP · MySQL (PDO) · HTML · CSS · JavaScript · Composer · XAMPP · VS Code · Git/GitHub · UML-Modellierung mit Visual Paradigm

## Projektstruktur

```
├── index.php / logout.php                 # Login und Sitzung
├── admin.php, ajout_admin.php             # Administration
├── agent.php, profile_agent.php           # Bereich der Praktikumsbeauftragten
├── gestion_etudiant.php, gestion_department.php,
│   gestion_periode.php, gestion_agent.php # Verwaltung von Studierenden, Abteilungen, Zeiträumen, Agents
├── affectation_stage.php, ajout_entreprise.php, lettre_affectation.php   # Zuweisung von Praktika
├── etudiant.php, nouvelle_demande.php     # Bereich der Studierenden
├── convertir_pdf.php, affiche22.php       # PDF-Erzeugung aus Word-Vorlagen
├── demande.docx                           # Word-Vorlage
├── db.php                                 # Datenbankverbindung
└── composer.json
```

## Lokale Installation

1. XAMPP installieren und Apache sowie MySQL starten
2. Projekt in den Ordner `htdocs` kopieren
3. In phpMyAdmin eine Datenbank `stage` anlegen und `stage.sql` importieren
4. Abhängigkeiten installieren: `composer install`
5. Im Browser öffnen: `http://localhost/<ordnername>/index.php`

Die Verbindungsdaten befinden sich in `db.php` (Standard-XAMPP: Benutzer `root`, kein Passwort).

## Autorin

**Hedir Metiyar** · Böblingen · hedirmetiyar@gmail.com
