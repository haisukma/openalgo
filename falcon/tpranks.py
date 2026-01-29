from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.common.keys import Keys
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from webdriver_manager.chrome import ChromeDriverManager
import time

USER = "diajengmahai@baliproject.id"
PASS = "Komariyah70!"
TICKER = "TSLA"

# Inisialisasi opsi dan driver
opts = Options()
opts.add_argument("--start-maximized")
driver = webdriver.Chrome(service=Service(ChromeDriverManager().install()), options=opts)
wait = WebDriverWait(driver, 20)

def search_ticker(driver, wait, symbol, mode="arrow"):
    """
    mode="arrow"  → ketik, arrow-down, Enter
    mode="click"  → ketik, klik item pertama
    """
    # 1) klik container search agar input aktif
    wait.until(EC.element_to_be_clickable((
        By.CSS_SELECTOR,
        "div.css-1hwfws3.trselect__value-container"
    ))).click()

    # 2) tunggu input muncul lalu ketik
    box = wait.until(EC.presence_of_element_located((
        By.CSS_SELECTOR,
        "input[placeholder='Type Expert or Stock']"
    )))
    box.clear()
    box.send_keys(symbol)
    time.sleep(0.5)    # beri jeda dropdown muncul

    if mode == "arrow":
        # arrow-down memilih item 0 → Enter confirm
        box.send_keys(Keys.ARROW_DOWN, Keys.RETURN)
    else:              # mode click
        first_opt = wait.until(EC.element_to_be_clickable((
            By.CSS_SELECTOR,
            "div.trselect__option, div.css-1n7v3ny-option"   # salah satu class react-select option
        )))
        first_opt.click()

    # 3) tunggu URL berisi /stocks/<symbol>
    wait.until(EC.url_contains(f"/stocks/{symbol.lower()}"))
    print(f"🔍 {symbol} — halaman forecast terbuka!")

try:
    # 1. Buka beranda TipRanks
    driver.get("https://www.tipranks.com")

    # 2. Klik ikon user (manWithCircle2)
    icon_btn = wait.until(EC.element_to_be_clickable(
        (By.CSS_SELECTOR, 'button i.icon-manWithCircle2')))
    icon_btn.click()

    # 3. Klik menu “Sign In”
    sign_in_menu = wait.until(EC.element_to_be_clickable(
        (By.XPATH, '//span[normalize-space()="Sign In" or normalize-space()="Sign in"]')))
    sign_in_menu.click()

    # 4. Tunggu halaman login
    wait.until(EC.url_contains("/sign-in"))

    # 5. Isi form login
    wait.until(EC.presence_of_element_located(
        (By.CSS_SELECTOR, 'input[type="email"][placeholder="Example: johndoe@gmail.com"]'))
    ).send_keys(USER)

    # 5. Isi password (berdasarkan placeholder)
    pwd = wait.until(EC.presence_of_element_located(
        (By.CSS_SELECTOR, 'input[type="password"][placeholder="Enter Your Password"]'))
    )
    pwd.click()
    pwd.send_keys(PASS)

    # 6. Klik tombol “Sign In”
    wait.until(EC.element_to_be_clickable(
        (By.XPATH, '//button[span[normalize-space()="Sign In"]]'))).click()
    print("✅ Login berhasil!")

    # 7. Cari ticker
    time.sleep(2)  # tunggu redirect selesai (opsional)
    search_ticker(driver, wait, TICKER)

    # 🔽 Tambahkan scraping atau screenshot di sini kalau perlu

finally:
    input("📌 Tekan Enter untuk keluar dan menutup browser...")
    driver.quit()