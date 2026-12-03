const fs = require('fs');
const path = require('path');

const mdPath = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md';
const diagramsDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/diagrams';
let md = fs.readFileSync(mdPath, 'utf8');

const allDiagramFiles = [
    { idx: 1, name: '01_peta_global_alur_sipadi', title: 'PETA GLOBAL ALUR SISTEM SIPADI' },
    { idx: 2, name: '10_alur_aktivitas_aktor_sipadi', title: 'ALUR AKTIVITAS & PERAN AKTOR SISTEM SIPADI' },
    { idx: 3, name: '11_alur_penambahan_assignment_jabatan', title: 'ALUR PENAMBAHAN ASSIGNMENT JABATAN (DUAL-ENTRY PATH)' },
    { idx: 4, name: '02_resolusi_data_era_dokumen', title: 'RESOLUSI DATA DOKUMEN (DUAL-ENGINE READ ADAPTER)' },
    { idx: 5, name: '12_alur_rekam_surat_masuk_eksternal', title: 'ALUR PEREKAMAN SURAT MASUK EKSTERNAL & DISPOSISI' },
    { idx: 6, name: '03_modul_rekam_activity', title: 'ACTIVITY DIAGRAM MODUL REKAM' },
    { idx: 7, name: '04_kotak_proses_sequence', title: 'SEQUENCE DIAGRAM KOTAK PROSES' },
    { idx: 8, name: '05_rantai_disposisi_flowchart', title: 'FLOWCHART ALUR SURAT & MEMORANDUM (DISPOSISI)' },
    { idx: 9, name: '06_modul_arsip_flowchart', title: 'FLOWCHART MODUL ARSIP SIPADI' },
    { idx: 10, name: '07_siklus_status_dokumen', title: 'SIKLUS STATUS DOKUMEN SIPADI' },
    { idx: 11, name: '08_pembatalan_dokumen_flowchart', title: 'FLOWCHART PEMBATALAN SURAT & MEMORANDUM' },
    { idx: 12, name: '09_class_diagram_model', title: 'MODEL ENTITY RELATIONSHIP ARSITEKTUR SIPADI' },

    { idx: 13, name: '13_dfd_level_0_konteks', title: 'DFD LEVEL 0: DIAGRAM KONTEKS GLOBAL SIPADI' },
    { idx: 14, name: '14_dfd_level_1_proses_inti', title: 'DFD LEVEL 1: ALIRAN DATA 5 PROSES INTI SIPADI' },
    { idx: 15, name: '15_dfd_level_2_kotak_proses_surat_masuk', title: 'DFD LEVEL 2: DEKOMPOSISI KOTAK PROSES & SURAT MASUK' },
    { idx: 16, name: '16_use_case_diagram_menyeluruh', title: 'USE CASE DIAGRAM: HAK AKSES & AKSI 5 AKTOR SIPADI' },
    { idx: 17, name: '17_flowchart_keputusan_kotak_proses', title: 'FLOWCHART KEPUTUSAN KOTAK PROSES (DECISION TREE)' },
    { idx: 18, name: '18_alur_integritas_hash_dan_qr_tte', title: 'FLOWCHART INTEGRITAS HASH SHA-256 & VERIFIKASI QR CODE TTE' },
    { idx: 19, name: '19_drd_physical_erd_database', title: 'DRD: PHYSICAL ENTITY RELATIONSHIP DIAGRAM DATABASE SIPADI' },
    { idx: 20, name: '20_uml_class_diagram_domain_models', title: 'UML CLASS DIAGRAM: DOMAIN MODELS & RELASI ELOQUENT LARAVEL' },
    { idx: 21, name: '21_uml_class_diagram_services_controllers', title: 'UML CLASS DIAGRAM: SERVICE, ACTION & CONTROLLER ARCHITECTURE' },
    { idx: 22, name: '22_topologi_infrastruktur_sipadi', title: 'TOPOLOGI INFRASTRUKTUR & DEPLOYMENT ENVIRONMENT SIPADI' }
];

const svgs = {};
allDiagramFiles.forEach(d => {
    const p = path.join(diagramsDir, d.name + '.svg');
    if (fs.existsSync(p)) svgs[d.name] = fs.readFileSync(p, 'utf8');
});

// Test replacement 1 to 12
let diagIdx = 0;
md = md.replace(/!\[(.*?)\]\(diagrams\/(.*?)\.svg\)(?:[\s\S]*?```mermaid[\s\S]*?```)?/g, (match, alt, name) => {
    const item = allDiagramFiles[diagIdx] || { name, title: alt };
    diagIdx++;
    return `<div class="diagram-card" data-idx="${diagIdx}">DIAGRAM ${diagIdx}: ${item.title}</div>`;
});

console.log("Replaced 1 to 12. diagIdx =", diagIdx);

// Test replacement 13 to 22
for (let i = 13; i <= 22; i++) {
    const dItem = allDiagramFiles.find(d => d.idx === i);
    const placeholder = `<!-- DIAGRAM_${i}_PLACEHOLDER -->`;
    if (md.includes(placeholder)) {
        md = md.replace(placeholder, `<div class="diagram-card" data-idx="${i}">DIAGRAM ${i}: ${dItem.title}</div>`);
        console.log(`Replaced DIAGRAM_${i}`);
    } else {
        console.warn(`NOT FOUND: ${placeholder}`);
    }
}

const totalCards = (md.match(/class="diagram-card"/g) || []).length;
console.log("Total diagram cards in test:", totalCards);
