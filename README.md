# Copenhagen Central Mall — Lost & Found System
**Januka Khadka | P2837476 | Bachelor's in Computer Science, Niels Brock**

---

## Setup (5 steps)

1. Extract ZIP → rename folder to `lf` → copy to `C:\xampp\htdocs\lf\`
2. Start **Apache** + **MySQL** in XAMPP
3. phpMyAdmin → New → name `lost_found_db` → Create → SQL tab → paste `database_setup.sql` → Go
4. Visit: http://localhost/lf/
5. Login: admin@lostandfound.com / password

---

## How it works for the mall

- **Visitors** report lost items on the website
- **Staff / finders** report found items and hand the physical item to the Customer Service Desk (Ground Floor, Main Entrance)
- **Customer Service (Admin)** holds all physical found items
- **Visitors** search for their item, submit a claim with verification answers
- **Admin** reviews the claim, compares answers with hidden details, approves or rejects
- **Visitor** receives a notification, visits the Customer Service Desk with valid ID, collects their item
- **Admin** marks the item as returned on the system

---

## Demo Accounts (password: `password`)
| Name  | Email | Role |
|---|---|---|
| Admin / Customer Service | admin@lostandfound.com | Admin |
| Alice | alice@example.com | User |
| Bob   | bob@example.com | User |
