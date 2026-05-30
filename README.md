# CrossCoin Shop - Premium Esports Top-Up Ecosystem

CrossCoin Shop is a production-quality, dark-themed, high-performance esports digital currency top-up and personal wallet marketplace for Garena / Crossfire eCoins. The system features dynamic pricing layouts, real-time timeline dispatch trackers, and manual-free direct wallet checkouts.

---

## 🚀 Step-by-Step XAMPP Setup Manual

### Step 1: Establish Project Folders
1. Navigate to your local XAMPP installation directory (typically `C:\xampp`).
2. Enter the standard web root folder: `C:\xampp\htdocs\`.
3. Create the required nested folder directory exactly as follows:
   `C:\xampp\htdocs\xampp\Project\`
4. Paste the entire project workspace files directly inside that directory. The final physical folder path must be:
   `C:\xampp\htdocs\xampp\Project\Ecoin\`

---

### Step 2: Initialize Database Server (MySQL)
1. Launch the **XAMPP Control Panel**.
2. Click **Start** next to the **Apache** web server and **MySQL** database modules.
3. Open your browser and navigate to the phpMyAdmin database panel:
   `http://localhost/phpmyadmin/`
4. Click **New** in the left menu to create a fresh schema. Name it precisely:
   `crosscoin_shop`
5. Click the **Import** tab on the top navigation bar.
6. Click **Browse...** and select the [database.sql](database.sql) file located in the root of the project folder:
   `C:\xampp\htdocs\xampp\Project\Ecoin\database.sql`
7. Click **Import** (or **Go**) at the bottom of the screen to populate all tables and seed standard bundles.

*Note:* If you launch the website directly, our built-in **Auto-Installer Engine** will attempt to execute and seed the database automatically if your local standard XAMPP server password is empty.

---

### Step 3: Access Storefront Portals

*   **Marketplace Storefront:**
    Open `http://localhost/xampp/Project/Ecoin/` in your browser.
*   **Gamer Client Demo Credentials:**
    *   *Identity:* `soldier@crosscoin.com`
    *   *Access Key:* `Soldier123!`
*   **Operations Console (Admin Command Portal):**
    Open `http://localhost/xampp/Project/Ecoin/admin/` in your browser.
    *   *Identity:* `admin@crosscoin.com`
    *   *Access Key:* `Admin123!`

---

## 🛠️ Portability Parameters

This project is engineered to be **portable and flash-drive friendly**:
*   No absolute paths are declared.
*   The system dynamically auto-detects its current subdirectory within standard server host URLs, ensuring that navigation, images, and receipt upload targets remain operational even when copied or renamed.
*   Security configurations support basic HTTP connections on standard XAMPP local loopbacks.
