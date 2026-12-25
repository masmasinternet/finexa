import { toJpeg, toPng } from 'html-to-image';
import { jsPDF } from 'jspdf';

// Membuat PDF dari lembar-lembar .sheet (kop + isi) dengan ukuran kertas yang pasti.
window.OPSYSPdf = {
    async save(paper, title) {
        const pages = document.getElementById('pages');
        const sheets = [...pages.querySelectorAll('.sheet')];
        if (!sheets.length) return;
        const zoom = pages.style.zoom;
        pages.style.zoom = '';
        const pdf = new jsPDF({ unit: 'mm', format: [paper.w, paper.h], orientation: 'portrait', compress: true });
        try {
            for (let i = 0; i < sheets.length; i++) {
                const img = await toJpeg(sheets[i], {
                    quality: 0.88, pixelRatio: 2.2, backgroundColor: '#ffffff', cacheBust: false,
                    style: { margin: '0', boxShadow: 'none' },
                });
                if (i) pdf.addPage([paper.w, paper.h], 'portrait');
                pdf.addImage(img, 'JPEG', 0, 0, paper.w, paper.h, undefined, 'FAST');
            }
        } finally {
            pages.style.zoom = zoom;
        }
        const name = (title || 'dokumen').replace(/[\\/:*?"<>|]+/g, '-').trim();
        pdf.save(name + '.pdf');
    },
    // Simpan elemen (mis. bagan organisasi) sebagai gambar PNG
    async png(el, title) {
        const url = await toPng(el, { pixelRatio: 2, backgroundColor: '#ffffff', width: el.scrollWidth, height: el.scrollHeight });
        const a = document.createElement('a');
        a.href = url; a.download = (title || 'gambar').replace(/[\\/:*?"<>|]+/g, '-').trim() + '.png';
        document.body.appendChild(a); a.click(); a.remove();
    },
};
