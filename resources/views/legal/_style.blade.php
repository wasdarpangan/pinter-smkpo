{{-- Tipografi sederhana dan seragam untuk halaman legal: semua teks rata kiri.
     Menimpa aturan tema .sign_form (judul dan paragraf rata tengah, jarak paragraf 47px). --}}
<style>
    .legal-page,
    .legal-page h2,
    .legal-page h4,
    .legal-page p,
    .legal-page li,
    .legal-page label {
        text-align: left;
    }
    .legal-page h2 {
        margin-bottom: 8px;
    }
    .legal-page h4 {
        font-size: 16px;
        font-weight: 600;
        color: #333;
        margin: 24px 0 8px;
    }
    .legal-page p,
    .legal-page li {
        font-size: 14px;
        line-height: 1.7;
        color: #555;
        margin-bottom: 8px;
    }
    .legal-page ol,
    .legal-page ul {
        padding-left: 22px;
        margin-bottom: 12px;
    }
    /* The theme removes list markers; legal text needs its numbering. */
    .legal-page ol > li {
        list-style: decimal;
    }
    .legal-page ul > li {
        list-style: disc;
    }
    .legal-page .legal-meta {
        color: #888;
        margin-bottom: 16px;
    }
</style>
