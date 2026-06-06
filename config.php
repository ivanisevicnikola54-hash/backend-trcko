<?php
/* ============================================================
   admin/config.php — podešavanja admin panela
   ============================================================ */

// Lozinka admin panela — čuva se kao HASH (ne čist tekst).
// Trenutna lozinka je: trcko-admin-2026
// DA PROMENIŠ LOZINKU: pokreni u terminalu (zameni NOVA_LOZINKA):
//   C:\xampp\php\php.exe -r "echo password_hash('NOVA_LOZINKA', PASSWORD_DEFAULT);"
// pa zalepi rezultat ovde dole.
const ADMIN_PASSWORD_HASH = '$2y$10$aDxlClvX9/xz7TuqG2mMCuKGE9VqUwcsxHwCpw.6SH3FoEdeqY.Fq';

// Konekcija na bazu (isto kao db.php)
const DB_HOST = '127.0.0.1';
const DB_NAME = 'trcko_db';
const DB_USER = 'root';
const DB_PASS = '';

// Posle koliko minuta neaktivnosti se admin automatski odjavljuje
const ADMIN_IDLE_MINUTES = 60;
