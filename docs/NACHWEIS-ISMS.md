# Nachweis ISMS – Modul `intranet`

Für das ISMS der Schule (Leitfaden Informationssicherheit in Volksschulen). Arbeitshilfe, keine Rechtsberatung; durch eine
Fachperson **noch nicht geprüft**.

Stand: 2026-12-24 · Modulversion: 0.1.0 (Entwicklung) · Höchste Stufe Kanton ZH: vertraulich

| Anforderung | Erfüllt durch das Modul | Erfüllt durch den Betrieb | Aufgabe der Schule | Status |
| --- | --- | --- | --- | --- |
| Zugriffsschutz | Rechte nach [ROLLEN-RECHTE](ROLLEN-RECHTE.md) und Zielgruppe, zweiter Faktor für alle Konten | HTTPS, Zugang zum Server | Gruppen zuweisen, Austritte sperren | Im Test |
| Protokollierung | Sicherheitsprotokoll, Änderungen je Feld | Aufbewahrung der Containerprotokolle | Protokolle regelmässig ansehen | Im Test |
| Datensicherung | Kopie der Datenbank vor jedem Update (SQLite) | verschlüsselte Sicherung ausserhalb des Servers samt Dokumenten, Wiederherstellung testen | – | Offen |
| Löschung und Archiv | tägliche Löschung nach Frist, Papierkorb mit 30 Tagen, Mitteilungen zuerst als Archivangebot, Löschregister in eigenem Volume | Volume des Löschregisters getrennt sichern | Angebote dem Archiv übergeben und entscheiden, Archivpflicht klären | Im Test |
| Verfügbarkeit | `/up` und `/health`, Rückkehr zum vorherigen Stand | Überwachung | Notfallnummern auch auf Papier | Offen |
| Schwachstellen | Prüfung der Abhängigkeiten, CodeQL | Updates einspielen | – | Im Test |
| Schadsoftware | feste Liste der Dateitypen, nur Download | Virenschutz auf den Geräten | – | Offen |
| Datenschutzvorfall | Zugriffe nachvollziehbar, Konten sofort sperrbar | Meldeweg | Vorlage «Datenschutzvorfall» übernehmen und anpassen | Offen |
