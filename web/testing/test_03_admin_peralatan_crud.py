import time
import pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait, Select
from selenium.webdriver.support import expected_conditions as EC

BASE_URL = "http://127.0.0.1:8000"

# Kredensial Admin
ADMIN_EMAIL = "admin@polibatam.ac.id"
ADMIN_PASSWORD = "password123"

# URL halaman kelola peralatan
PERALATAN_URL = f"{BASE_URL}/admin/kelola-peralatan"

# Data uji sementara
DATA_KODE = "ALT-999"
DATA_NAMA_AWAL = "Proyektor Uji Selenium"
DATA_NAMA_EDIT = "Proyektor Uji Selenium Edited"
DATA_STOK_AWAL = "5"
DATA_UNIT_AWAL = "5"
DATA_STOK_EDIT = "8"
DATA_UNIT_EDIT = "10"
DATA_LOKASI = "SBUM Gudang Utama"
DATA_DESKRIPSI = "Peralatan sementara untuk pengujian otomatis Selenium."


@pytest.fixture(scope="function")
def driver():
    driver = webdriver.Chrome()
    driver.maximize_window()
    yield driver
    driver.quit()


def login_admin(driver, wait):
    """Login sebagai Admin."""
    driver.get(f"{BASE_URL}/login")

    email_field = wait.until(EC.element_to_be_clickable((By.ID, "login_id")))
    email_field.clear()
    email_field.send_keys(ADMIN_EMAIL)

    password_field = wait.until(EC.element_to_be_clickable((By.ID, "password")))
    password_field.clear()
    password_field.send_keys(ADMIN_PASSWORD)

    login_button = wait.until(
        EC.element_to_be_clickable((By.XPATH, "//button[@type='submit']"))
    )
    login_button.click()

    wait.until(lambda d: "/admin/dashboard" in d.current_url)
    print("Login admin berhasil.")


def test_admin_peralatan_crud(driver):
    wait = WebDriverWait(driver, 15)

    # 1. Login sebagai Admin
    login_admin(driver, wait)

    # 2. Buka halaman Kelola Peralatan
    driver.get(PERALATAN_URL)
    wait.until(EC.presence_of_element_located((By.TAG_NAME, "body")))
    time.sleep(0.5)

    # =========================================================
    # CREATE: Tambah Peralatan Baru
    # =========================================================
    btn_tambah = wait.until(
        EC.element_to_be_clickable(
            (By.XPATH, "//button[@onclick='openTambahModal()']")
        )
    )
    btn_tambah.click()

    modal_tambah = wait.until(
        EC.visibility_of_element_located((By.ID, "modalTambahPeralatan"))
    )
    time.sleep(0.3)

    modal_tambah.find_element(By.NAME, "name_alat").send_keys(DATA_NAMA_AWAL)
    modal_tambah.find_element(By.NAME, "kode_alat").send_keys(DATA_KODE)

    stok_input = modal_tambah.find_element(By.NAME, "stok")
    driver.execute_script("arguments[0].value = '';", stok_input)
    stok_input.send_keys(DATA_STOK_AWAL)

    unit_input = modal_tambah.find_element(By.NAME, "jumlah_unit")
    driver.execute_script("arguments[0].value = '';", unit_input)
    unit_input.send_keys(DATA_UNIT_AWAL)

    Select(modal_tambah.find_element(By.NAME, "status_alat")).select_by_value(
        "tersedia"
    )
    modal_tambah.find_element(By.NAME, "lokasi_penyimpanan").send_keys(
        DATA_LOKASI
    )

    # Pilih PIC pertama jika tersedia (opsional)
    select_pic = Select(modal_tambah.find_element(By.NAME, "id_number_pic"))
    if len(select_pic.options) > 1:
        select_pic.select_by_index(1)

    modal_tambah.find_element(By.NAME, "deskripsi_alat").send_keys(
        DATA_DESKRIPSI
    )

    btn_simpan = wait.until(
        EC.element_to_be_clickable(
            (
                By.XPATH,
                "//div[@id='modalTambahPeralatan']//button[@type='submit']",
            )
        )
    )
    btn_simpan.click()
    time.sleep(1.5)

    # =========================================================
    # READ: Pastikan card peralatan baru muncul
    # =========================================================
    card_baru = wait.until(
        EC.presence_of_element_located(
            (
                By.XPATH,
                f"//div[contains(@class, 'group')][contains(., '{DATA_KODE}')]",
            )
        )
    )
    print(f"CREATE & READ berhasil: '{DATA_KODE} - {DATA_NAMA_AWAL}' ditemukan.")

    # =========================================================
    # UPDATE: Edit Peralatan via Modal Edit
    # =========================================================
    btn_edit = card_baru.find_element(
        By.XPATH, ".//button[contains(., 'Edit Peralatan')]"
    )
    driver.execute_script("arguments[0].click();", btn_edit)

    input_edit_nama = wait.until(
        EC.visibility_of_element_located((By.ID, "editNameAlat"))
    )
    time.sleep(0.3)

    driver.execute_script("arguments[0].value = '';", input_edit_nama)
    input_edit_nama.send_keys(DATA_NAMA_EDIT)

    input_edit_stok = driver.find_element(By.ID, "editStokAlat")
    driver.execute_script("arguments[0].value = '';", input_edit_stok)
    input_edit_stok.send_keys(DATA_STOK_EDIT)

    input_edit_unit = driver.find_element(By.ID, "editJumlahUnitAlat")
    driver.execute_script("arguments[0].value = '';", input_edit_unit)
    input_edit_unit.send_keys(DATA_UNIT_EDIT)

    Select(driver.find_element(By.ID, "editStatusAlat")).select_by_value(
        "tidak_tersedia"
    )

    btn_update = wait.until(
        EC.element_to_be_clickable(
            (
                By.XPATH,
                "//form[@id='formEditPeralatan']//button[@type='submit']",
            )
        )
    )
    btn_update.click()
    time.sleep(1.5)

    # Verifikasi UPDATE berdasarkan kode alat
    card_edit = wait.until(
        EC.presence_of_element_located(
            (
                By.XPATH,
                f"//div[contains(@class, 'group')][contains(., '{DATA_KODE}')]",
            )
        )
    )
    print(f"UPDATE berhasil untuk '{DATA_KODE}'.")

    # =========================================================
    # DELETE: Hapus Peralatan via Modal Konfirmasi Hapus
    # =========================================================
    btn_hapus = card_edit.find_element(
        By.XPATH, ".//button[contains(., 'Hapus')]"
    )
    driver.execute_script("arguments[0].click();", btn_hapus)

    btn_konfirmasi_hapus = wait.until(
        EC.element_to_be_clickable(
            (
                By.XPATH,
                "//form[@id='formHapusPeralatan']//button[@type='submit']",
            )
        )
    )
    btn_konfirmasi_hapus.click()
    time.sleep(1.5)

    # Pastikan card dengan kode tersebut sudah tidak ada di halaman
    wait.until(
        lambda d: len(
            d.find_elements(
                By.XPATH,
                f"//div[contains(@class, 'group')][contains(., '{DATA_KODE}')]",
            )
        )
        == 0
    )
    print(f"DELETE berhasil: '{DATA_KODE}' sudah terhapus.")