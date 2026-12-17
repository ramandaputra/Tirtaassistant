# TirtAssistant — AI-Powered Knowledge Base & Virtual Assistant

TirtAssistant is a web-based AI virtual assistant developed for PERUMDA Air Minum Tirta Kepri. It uses Retrieval-Augmented Generation (RAG) to provide answers based on official company documents and knowledge sources.

The system combines a document management interface, semantic search, Google Gemini AI, and an embeddable chat widget for customer-facing websites.

## 1. Problem Solved

Customers often need to search through multiple documents to find information about water services, tariffs, payment procedures, service disruptions, and administrative requirements.

Manually searching through documents can take time and make information difficult to access.

TirtAssistant addresses this problem through:

- **Centralized Knowledge Base:** Stores company reference documents in one place.
- **AI-Powered Question Answering:** Generates responses based on relevant knowledge base content.
- **Semantic Search:** Retrieves information based on meaning rather than exact keyword matching.
- **Document Source References:** Displays document sources used to generate answers.
- **Embeddable Chat Widget:** Allows the virtual assistant to be integrated into external websites.
- **Conversation History:** Maintains chat sessions and previous messages.

## 2. How to Run

### Requirements

- PHP 8.3 or later
- Composer
- Node.js and npm
- Laravel 13
- MySQL or SQLite
- Google Gemini API Key

### Installation

Clone the repository:

```bash
git clone https://github.com/ramandaputra/Tirtaassistant.git
```

Navigate to the project directory:

```bash
cd Tirtaassistant
```

Install PHP dependencies:

```bash
composer install
```

Install frontend dependencies:

```bash
npm install
```

Create the environment file:

```bash
cp .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

Configure the database connection and Google Gemini API credentials in `.env` and the corresponding Laravel service configuration.

Run database migrations:

```bash
php artisan migrate
```

Build frontend assets:

```bash
npm run build
```

Start the development server:

```bash
php artisan serve
```

Open the application:

```text
http://127.0.0.1:8000
```

### Main Routes

| Route | Description |
|---|---|
| `/` | Application landing page |
| `/chatbot` | Chatbot interface |
| `/login` | Administrator login |
| `/knowledge-base` | Knowledge Base management (authenticated) |
| `/widget.js` | Embeddable chatbot JavaScript |

## 3. Example Output

The application provides the following main interfaces:

| Component | Example Output |
|---|---|
| Knowledge Base | Document uploads, document status, processing statistics, and document management. |
| AI Chatbot | Interactive conversations with AI-generated answers. |
| Semantic Search | Relevant document chunks retrieved based on question similarity. |
| Source References | Document names associated with generated responses. |
| Chat Widget | Floating chatbot interface that can be embedded into external websites. |

### Supported Knowledge Base Documents

The document manager accepts:

- PDF (`.pdf`)
- Text (`.txt`)
- CSV (`.csv`)
- Markdown (`.md`)

Maximum upload size: **10 MB per file**.

### Example Conversation

**User:**

```text
Apa saja persyaratan pemasangan sambungan air baru?
```

**TirtAssistant:**

```text
Persyaratan pemasangan sambungan air baru
dapat dilihat berdasarkan dokumen resmi
yang tersedia di Knowledge Base.

Silakan periksa dokumen sumber untuk
mengetahui persyaratan administrasi
dan prosedur pendaftaran.
```

*Note: The actual response depends on the uploaded knowledge base documents and retrieved context.*

### Embeddable Chat Widget

The chatbot can be integrated into another website using:

```html
<script
    src="https://your-domain.com/widget.js"
    defer>
</script>
```

Replace `your-domain.com` with the actual application domain.

## 4. Technical Decisions

| Technology | Purpose |
|---|---|
| Laravel 13 | Backend framework and application routing. |
| PHP 8.3 | Server-side application development. |
| Livewire 4 | Reactive Knowledge Base management interface. |
| Google Gemini API | Text generation and embedding generation. |
| RAG Architecture | Combines document retrieval with AI-generated responses. |
| Cosine Similarity | Measures semantic similarity between query and document embeddings. |
| Smalot PDF Parser | Extracts text from PDF documents. |
| Eloquent ORM | Database operations and model relationships. |
| Vite | Frontend asset bundling. |
| Tailwind CSS 4 | Frontend styling. |
| JavaScript | Embeddable chatbot widget implementation. |

### RAG Processing Workflow

The system follows this document processing and retrieval workflow:

1. **Document Upload:** Administrator uploads reference documents.
2. **Text Extraction:** Extracts text from supported document formats.
3. **Text Chunking:** Divides extracted content into smaller sections.
4. **Embedding Generation:** Generates vector embeddings using Google Gemini.
5. **Vector Storage:** Stores document chunks and embeddings in the database.
6. **Semantic Retrieval:** Converts user questions into embeddings and retrieves relevant document chunks using cosine similarity.
7. **AI Response Generation:** Sends retrieved context and conversation history to Gemini.
8. **Source Attribution:** Returns relevant document references alongside the response.

## 5. Limitations

The current implementation has the following limitations:

- Answer accuracy depends on the quality and completeness of uploaded documents.
- Document uploads are limited to PDF, TXT, CSV, and Markdown formats, with a maximum size of 10 MB per file.
- Semantic search currently calculates cosine similarity against stored embeddings rather than using a dedicated vector database.
- Embedding generation and AI responses depend on Google Gemini API availability and usage limits.
- The chatbot may not provide reliable answers when relevant information is missing from the Knowledge Base.
- The current document processing flow uses synchronous dispatch from the upload interface, which may affect performance when processing large documents.
- Production deployment requires additional security, monitoring, and performance validation.

## 6. Next Issues

The following issues are proposed for future development:

1. **Advanced Document Processing:** Improve document extraction, chunking strategies, background processing, and support for additional document formats.
2. **Conversation Management:** Add administrator tools for viewing, searching, monitoring, and managing customer chat sessions.
3. **RAG Evaluation and Security:** Implement retrieval accuracy evaluation, response validation, prompt injection protection, API rate limiting, and access control.

---

# TirtAssistant — Asisten Virtual AI & Knowledge Base

TirtAssistant adalah aplikasi asisten virtual berbasis web yang dikembangkan untuk PERUMDA Air Minum Tirta Kepri. Sistem ini menggunakan pendekatan Retrieval-Augmented Generation (RAG) untuk memberikan jawaban berdasarkan dokumen resmi dan sumber pengetahuan perusahaan.

Sistem menggabungkan antarmuka manajemen dokumen, pencarian semantik, Google Gemini AI, dan widget chatbot yang dapat diintegrasikan ke website eksternal.

## 1. Masalah yang Diselesaikan

Pelanggan sering kali perlu mencari informasi dari berbagai dokumen untuk mengetahui layanan air minum, tarif, prosedur pembayaran, gangguan layanan, dan persyaratan administrasi.

Pencarian dokumen secara manual membutuhkan waktu dan membuat informasi sulit diakses.

TirtAssistant mengatasi permasalahan tersebut melalui:

- **Centralized Knowledge Base:** Mengelola dokumen referensi perusahaan dalam satu tempat.
- **AI-Powered Question Answering:** Menghasilkan jawaban berdasarkan konten Knowledge Base yang relevan.
- **Semantic Search:** Menemukan informasi berdasarkan kesamaan makna, bukan hanya kecocokan kata kunci.
- **Document Source References:** Menampilkan sumber dokumen yang digunakan untuk menghasilkan jawaban.
- **Embeddable Chat Widget:** Memungkinkan asisten virtual diintegrasikan ke website eksternal.
- **Conversation History:** Menyimpan sesi percakapan dan pesan sebelumnya.

## 2. Cara Menjalankan

### Persyaratan

- PHP 8.3 atau lebih baru
- Composer
- Node.js dan npm
- Laravel 13
- MySQL atau SQLite
- Google Gemini API Key

### Instalasi

Clone repository:

```bash
git clone https://github.com/ramandaputra/Tirtaassistant.git
```

Masuk ke direktori proyek:

```bash
cd Tirtaassistant
```

Instal dependensi PHP:

```bash
composer install
```

Instal dependensi frontend:

```bash
npm install
```

Buat file environment:

```bash
cp .env.example .env
```

Generate application key:

```bash
php artisan key:generate
```

Konfigurasikan koneksi database dan kredensial Google Gemini API melalui `.env` dan konfigurasi service Laravel yang sesuai.

Jalankan migrasi database:

```bash
php artisan migrate
```

Build asset frontend:

```bash
npm run build
```

Jalankan development server:

```bash
php artisan serve
```

Buka aplikasi:

```text
http://127.0.0.1:8000
```

### Route Utama

| Route | Deskripsi |
|---|---|
| `/` | Halaman utama aplikasi |
| `/chatbot` | Antarmuka chatbot |
| `/login` | Login administrator |
| `/knowledge-base` | Manajemen Knowledge Base (memerlukan autentikasi) |
| `/widget.js` | JavaScript chatbot yang dapat diintegrasikan ke website |

## 3. Contoh Output

Aplikasi menyediakan beberapa antarmuka utama:

| Komponen | Contoh Output |
|---|---|
| Knowledge Base | Upload dokumen, status dokumen, statistik pemrosesan, dan manajemen dokumen. |
| AI Chatbot | Percakapan interaktif dengan jawaban yang dihasilkan AI. |
| Semantic Search | Pengambilan potongan dokumen relevan berdasarkan kemiripan pertanyaan. |
| Source References | Nama dokumen yang digunakan sebagai sumber jawaban. |
| Chat Widget | Antarmuka chatbot mengambang yang dapat diintegrasikan ke website eksternal. |

### Format Dokumen Knowledge Base

Manajemen dokumen mendukung:

- PDF (`.pdf`)
- Text (`.txt`)
- CSV (`.csv`)
- Markdown (`.md`)

Ukuran maksimum: **10 MB per file**.

### Contoh Percakapan

**Pengguna:**

```text
Apa saja persyaratan pemasangan sambungan air baru?
```

**TirtAssistant:**

```text
Persyaratan pemasangan sambungan air baru
dapat dilihat berdasarkan dokumen resmi
yang tersedia di Knowledge Base.

Silakan periksa dokumen sumber untuk
mengetahui persyaratan administrasi
dan prosedur pendaftaran.
```

*Catatan: Jawaban aktual bergantung pada dokumen Knowledge Base yang telah diunggah dan konteks yang berhasil ditemukan.*

### Embeddable Chat Widget

Chatbot dapat diintegrasikan ke website lain menggunakan:

```html
<script
    src="https://domain-anda.com/widget.js"
    defer>
</script>
```

Ganti `domain-anda.com` dengan domain aplikasi yang sebenarnya.

## 4. Keputusan Teknis

| Teknologi | Kegunaan |
|---|---|
| Laravel 13 | Framework backend dan routing aplikasi. |
| PHP 8.3 | Pengembangan aplikasi sisi server. |
| Livewire 4 | Antarmuka manajemen Knowledge Base yang reaktif. |
| Google Gemini API | Generasi teks dan embedding. |
| RAG Architecture | Menggabungkan pencarian dokumen dengan jawaban yang dihasilkan AI. |
| Cosine Similarity | Mengukur kemiripan semantik antara pertanyaan dan embedding dokumen. |
| Smalot PDF Parser | Mengekstrak teks dari dokumen PDF. |
| Eloquent ORM | Operasi database dan relasi model. |
| Vite | Bundling asset frontend. |
| Tailwind CSS 4 | Styling antarmuka frontend. |
| JavaScript | Implementasi widget chatbot yang dapat diintegrasikan. |

### Alur Pemrosesan RAG

Sistem menggunakan alur pemrosesan dan pencarian dokumen berikut:

1. **Document Upload:** Administrator mengunggah dokumen referensi.
2. **Text Extraction:** Mengekstrak teks dari format dokumen yang didukung.
3. **Text Chunking:** Membagi konten menjadi beberapa bagian yang lebih kecil.
4. **Embedding Generation:** Menghasilkan vector embedding menggunakan Google Gemini.
5. **Vector Storage:** Menyimpan potongan dokumen dan embedding ke database.
6. **Semantic Retrieval:** Mengubah pertanyaan pengguna menjadi embedding dan mencari potongan dokumen relevan menggunakan cosine similarity.
7. **AI Response Generation:** Mengirimkan konteks hasil pencarian dan riwayat percakapan ke Gemini.
8. **Source Attribution:** Mengembalikan referensi dokumen yang relevan bersama jawaban.

## 5. Batasan

Implementasi saat ini memiliki beberapa batasan:

- Akurasi jawaban bergantung pada kualitas dan kelengkapan dokumen yang diunggah.
- Upload dokumen dibatasi pada format PDF, TXT, CSV, dan Markdown dengan ukuran maksimum 10 MB per file.
- Pencarian semantik saat ini menghitung cosine similarity terhadap embedding yang tersimpan, bukan menggunakan dedicated vector database.
- Pembuatan embedding dan jawaban AI bergantung pada ketersediaan serta batas penggunaan Google Gemini API.
- Chatbot mungkin tidak dapat memberikan jawaban yang andal apabila informasi terkait tidak tersedia di Knowledge Base.
- Alur pemrosesan dokumen saat ini menggunakan dispatch sinkron dari antarmuka upload, sehingga dapat memengaruhi performa ketika memproses dokumen berukuran besar.
- Deployment produksi masih memerlukan penguatan keamanan, monitoring, dan validasi performa.

## 6. Tiga Issue Berikutnya

Berikut tiga issue yang menjadi prioritas pengembangan selanjutnya:

1. **Advanced Document Processing:** Meningkatkan ekstraksi dokumen, strategi chunking, pemrosesan background, dan dukungan format dokumen tambahan.
2. **Conversation Management:** Menambahkan fitur administrator untuk melihat, mencari, memantau, dan mengelola sesi percakapan pelanggan.
3. **RAG Evaluation and Security:** Mengimplementasikan evaluasi akurasi retrieval, validasi jawaban, perlindungan prompt injection, pembatasan API, dan kontrol akses.
