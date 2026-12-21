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

# URL halaman kelola ruangan
RUANGAN_URL = f"{BASE_URL}/admin/kelola-ruangan"

# Data uji sementara
DATA_KODE = "TST-999"
DATA_NAMA_AWAL = "Ruang Uji Selenium 101"
DATA_GEDUNG = "Gedung Utama"
DATA_LANTAI = "2"
DATA_KAPASITAS = "40"
DATA_KAPASITAS_EDIT = "60"
DATA_DESKRIPSI = "Ruangan sementara untuk pengujian otomatis Selenium."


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


def test_admin_ruangan_crud(driver):
    wait = WebDriverWait(driver, 15)

    # 1. Login sebagai Admin
    login_admin(driver, wait)

    # 2. Buka halaman Kelola Ruangan
    driver.get(RUANGAN_URL)
    wait.until(EC.presence_of_element_located((By.ID, "ruanganGrid")))
    time.sleep(0.5)

    # =========================================================
    # CREATE: Tambah Ruangan Baru
    # =========================================================
    btn_tambah = wait.until(
        EC.element_to_be_clickable(
            (By.XPATH, "//button[@onclick='openModalTambah()']")
        )
    )
    btn_tambah.click()

    # Tunggu modal tambah terbuka
    wait.until(EC.visibility_of_element_located((By.ID, "kode_ruangan")))

    driver.find_element(By.ID, "kode_ruangan").send_keys(DATA_KODE)
    driver.find_element(By.ID, "name_ruangan").send_keys(DATA_NAMA_AWAL)
    driver.find_element(By.ID, "nama_gedung").send_keys(DATA_GEDUNG)
    driver.find_element(By.ID, "nomor_lantai").send_keys(DATA_LANTAI)
    driver.find_element(By.ID, "kapasitas").send_keys(DATA_KAPASITAS)

    # Pilih PIC pertama yang tersedia di dropdown (index 1, melewati placeholder)
    select_pic = Select(driver.find_element(By.ID, "id_number"))
    select_pic.select_by_index(1)

    # Pilih status 'tersedia'
    select_status = Select(driver.find_element(By.ID, "status_ruangan"))
    select_status.select_by_value("tersedia")

    # Centang 1 fasilitas (opsional)
    driver.find_element(
        By.XPATH, "//div[@id='modalTambahRuangan']//input[@value='AC']"
    ).click()

    # Isi deskripsi (opsional)
    driver.find_element(By.ID, "deskripsi_ruangan").send_keys(DATA_DESKRIPSI)

    # Klik tombol Simpan Ruangan
    btn_simpan = wait.until(
        EC.element_to_be_clickable(
            (By.XPATH, "//div[@id='modalTambahRuangan']//button[@type='submit']")
        )
    )
    btn_simpan.click()
    time.sleep(1.5)

    # =========================================================
    # READ: Pastikan card ruangan baru muncul
    # =========================================================
    card_baru = wait.until(
        EC.presence_of_element_located(
            (
                By.XPATH,
                f"//div[contains(@class, 'ruangan-card')][contains(., '{DATA_KODE}')]",
            )
        )
    )
    print(f"CREATE & READ berhasil: '{DATA_KODE} - {DATA_NAMA_AWAL}' ditemukan.")

    # =========================================================
    # UPDATE: Edit Ruangan via Modal Edit
    # =========================================================
    btn_edit = card_baru.find_element(
        By.XPATH, ".//button[contains(., 'Edit Ruangan')]"
    )
    driver.execute_script("arguments[0].click();", btn_edit)

    input_edit_gedung = wait.until(
        EC.visibility_of_element_located((By.ID, "edit_nama_gedung"))
    )
    time.sleep(0.3)

    # Isi kolom Gedung karena di modal edit nilainya kosong & wajib (required)
    driver.execute_script("arguments[0].value = '';", input_edit_gedung)
    input_edit_gedung.send_keys(DATA_GEDUNG)

    # Ubah kapasitas & status (sesuai field yang di-update oleh RuanganController)
    input_edit_kapasitas = driver.find_element(By.ID, "edit_kapasitas")
    driver.execute_script("arguments[0].value = '';", input_edit_kapasitas)
    input_edit_kapasitas.send_keys(DATA_KAPASITAS_EDIT)

    Select(driver.find_element(By.ID, "edit_status_ruangan")).select_by_value(
        "tidak_tersedia"
    )

    btn_update = wait.until(
        EC.element_to_be_clickable(
            (By.XPATH, "//form[@id='formEditRuangan']//button[@type='submit']")
        )
    )
    btn_update.click()
    time.sleep(1.5)

    # Verifikasi UPDATE berdasarkan kode ruangan & perubahan kapasitas
    card_edit = wait.until(
        EC.presence_of_element_located(
            (
                By.XPATH,
                f"//div[contains(@class, 'ruangan-card')][contains(., '{DATA_KODE}')][contains(., '{DATA_KAPASITAS_EDIT} orang')]",
            )
        )
    )
    print(
        f"UPDATE berhasil: kapasitas '{DATA_KODE}' berubah menjadi {DATA_KAPASITAS_EDIT} orang & tidak tersedia."
    )

    # =========================================================
    # DELETE: Hapus Ruangan via Modal Konfirmasi Hapus
    # =========================================================
    btn_hapus = card_edit.find_element(
        By.XPATH, ".//button[contains(., 'Hapus')]"
    )
    driver.execute_script("arguments[0].click();", btn_hapus)

    btn_konfirmasi_hapus = wait.until(
        EC.element_to_be_clickable(
            (By.XPATH, "//form[@id='formHapusRuangan']//button[@type='submit']")
        )
    )
    btn_konfirmasi_hapus.click()
    time.sleep(1.5)

    # Pastikan card dengan kode tersebut sudah tidak ada di halaman
    wait.until(
        lambda d: len(
            d.find_elements(
                By.XPATH,
                f"//div[contains(@class, 'ruangan-card')][contains(., '{DATA_KODE}')]",
            )
        )
        == 0
    )
    print(f"DELETE berhasil: '{DATA_KODE}' sudah terhapus.")