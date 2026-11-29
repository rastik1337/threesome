# Threesome Gallery

Aplikace běží v Dockeru pro zajištění jednotného vývojového prostředí. Je dostupná na portu [8080](http://localhost:8080).

Spuštění kontejnerů:

```bash
docker compose up -d
```

Zastavení kontejnerů:

```bash
docker compose down -v
```

## Testovací účty

Po spuštění čisté databáze jsou připraveny následující účty:

| Login | Heslo | Role |
| :--- | :--- | :--- |
| `admin` | `admin` | Administrátor |
| `novak` | `password123` | Uživatel |
| `svobodova` | `password123` | Uživatel |

## Funkce aplikace

- **Galerie (`/`)**
  - Veřejné prohlížení příspěvků (jedna nebo více fotografií s přepínáním a modálním oknem).
  - Přihlášení uživatelé mohou nahrávat příspěvky s více fotografiemi (automatický převod na JPEG), lajkovat, komentovat a mazat své vlastní příspěvky.
- **Účet a profil (`/register`, `/login`, `/profile`, `/profile/edit`)**
  - Registrace s volitelným avatarem, přihlášení a odhlášení.
  - Zobrazení a editace vlastních údajů, změna avatara a hesla. Osobní údaje jsou v databázi šifrované.
- **Pošta (`/mailbox`, `/mailbox/compose`)**
  - Interní šifrované zprávy mezi registrovanými uživateli s našeptávačem příjemce.
  - Podpora konverzačních vláken a odpovědí, přehled příchozích/odeslaných zpráv a průběžná kontrola nepřečtených zpráv.
- **Administrace (`/admin/users`)**
  - Dostupná pouze pro roli `admin`.
  - Přehled všech uživatelů, editace jejich údajů, reset hesla a změna role (nelze odebrat práva poslednímu administrátorovi).
  - Administrátor může v galerii mazat příspěvky libovolného uživatele.
