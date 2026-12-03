const { execSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const baseDir = 'E:/Local/SIPADI';
const auditDir = path.join(baseDir, 'docs', 'laporan-audit-bug-sipadi');
const logPath = path.join(baseDir, 'storage', 'logs', 'laravel.log');

console.log('=== STARTING SIPADI COMPREHENSIVE 7-PILLAR AUDIT ===');
const auditReport = {
    timestamp: new Date().toISOString(),
    environment: {},
    pillar1_workflow: {},
    pillar2_backend_logs: {},
    pillar3_ui_frontend: {},
    pillar4_data_integrity: {},
    pillar5_security: {},
    pillar6_container_doc_engine: {},
    pillar7_multi_assignment: {},
    findings: []
};

// Helper to run MySQL query in container (READ-ONLY)
function runSql(query) {
    const cleanQuery = query.replace(/"/g, '\\"');
    const cmd = `docker exec sipadi-mysql mysql -usipadi_codex -pSipadi71 sipadi -e "${cleanQuery}" --batch --raw`;
    try {
        const out = execSync(cmd, { encoding: 'utf8', stdio: ['pipe', 'pipe', 'ignore'] });
        const lines = out.trim().split('\n');
        if (lines.length <= 1) return [];
        const headers = lines[0].split('\t');
        return lines.slice(1).map(row => {
            const vals = row.split('\t');
            const obj = {};
            headers.forEach((h, i) => obj[h] = vals[i] || null);
            return obj;
        });
    } catch (e) {
        return { error: e.message };
    }
}

// ---------------- PILAR 1: WORKFLOW & TRANSACTION AUDIT ----------------
console.log('--- 1. Auditing Workflow & Transactions ---');
const skStatus = runSql('SELECT status_surat as status, COUNT(*) as total FROM tb_surat_keluar GROUP BY status_surat');
const memoStatus = runSql('SELECT status_memo as status, COUNT(*) as total FROM tb_memo GROUP BY status_memo');
const smStatus = runSql('SELECT COUNT(*) as total FROM tb_surat_masuk');

// Duplicate document numbers on final documents
const dupSk = runSql('SELECT nomor_surat, COUNT(*) as count FROM tb_surat_keluar WHERE status_surat = "selesai" AND nomor_surat IS NOT NULL AND nomor_surat != "" GROUP BY nomor_surat HAVING count > 1 LIMIT 10');
const dupMemo = runSql('SELECT nomor_memo, COUNT(*) as count FROM tb_memo WHERE status_memo = "selesai" AND nomor_memo IS NOT NULL AND nomor_memo != "" GROUP BY nomor_memo HAVING count > 1 LIMIT 10');

// Stuck documents (> 30 days in pending review or signing)
const stuckSk = runSql('SELECT id_surat_keluar as id, perihal, status_surat as status, created_at FROM tb_surat_keluar WHERE status_surat IN ("menunggu_persetujuan", "menunggu_ttd") AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY) LIMIT 10');
const stuckMemo = runSql('SELECT id_memo as id, perihal, status_memo as status, created_at FROM tb_memo WHERE status_memo IN ("menunggu_persetujuan", "menunggu_ttd") AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY) LIMIT 10');

// Disposisi targeting inactive assignments (tb_disposisi_suratmasuk / tb_disposisi_memo)
const inactiveDisposisi = runSql('SELECT d.id_disposisi, d.id_surat_masuk, d.id_tujuan, ja.id_karyawan, d.created_at FROM tb_disposisi_suratmasuk d JOIN tb_jabatan_assignment ja ON d.id_tujuan = ja.id WHERE ja.is_active = 0 LIMIT 10');

auditReport.pillar1_workflow = {
    surat_keluar_by_status: skStatus,
    memo_by_status: memoStatus,
    surat_masuk_total: smStatus,
    duplicate_nomor_surat: dupSk,
    duplicate_nomor_memo: dupMemo,
    stuck_surat_keluar: stuckSk,
    stuck_memo: stuckMemo,
    disposisi_to_inactive_target: inactiveDisposisi
};

// ---------------- PILAR 2: BACKEND LOGS & EXCEPTIONS ----------------
console.log('--- 2. Auditing Backend Logs & Exceptions ---');
let errorLogStats = { total_lines: 0, exceptions: {} };
if (fs.existsSync(logPath)) {
    const logContent = fs.readFileSync(logPath, 'utf8');
    errorLogStats.total_lines = logContent.split('\n').length;
    
    // Find all error blocks
    const errorMatches = logContent.match(/\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\] local\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.*?)(?=\n\{|\n\[stacktrace\]|\r?\n)/g) || [];
    errorLogStats.total_errors = errorMatches.length;

    // Group common exceptions
    const exMap = {};
    errorMatches.forEach(m => {
        const cleaned = m.replace(/^\[.*?\] local\.\w+: /, '').substring(0, 100);
        exMap[cleaned] = (exMap[cleaned] || 0) + 1;
    });
    errorLogStats.exceptions = exMap;
}
auditReport.pillar2_backend_logs = errorLogStats;

// Check model definitions for Karyawan.php assignments
const karyawanModelPath = path.join(baseDir, 'app', 'Models', 'Karyawan.php');
let karyawanModelAnalysis = {};
if (fs.existsSync(karyawanModelPath)) {
    const kContent = fs.readFileSync(karyawanModelPath, 'utf8');
    karyawanModelAnalysis.has_assignments = /function\s+assignments\s*\(/.test(kContent);
    karyawanModelAnalysis.has_jabatan_assignments = /function\s+jabatanAssignments\s*\(/.test(kContent);
    karyawanModelAnalysis.relations = (kContent.match(/public function \w+\(\)/g) || []).map(r => r.replace('public function ', '').replace('()', ''));
}
auditReport.pillar2_backend_logs.karyawan_model_audit = karyawanModelAnalysis;

// ---------------- PILAR 4: DATA INTEGRITY & DUAL-ENGINE ----------------
console.log('--- 4. Auditing Data Integrity & Dual-Engine ---');
// SELESAI documents without SIGNER in tb_document_actors
const orphanSkSigner = runSql('SELECT COUNT(*) as count FROM tb_surat_keluar sk WHERE sk.status_surat = "selesai" AND NOT EXISTS (SELECT 1 FROM tb_document_actors da WHERE da.document_type = "SuratKeluar" AND da.document_id = sk.id_surat_keluar AND da.role = "SIGNER")');
const orphanMemoSigner = runSql('SELECT COUNT(*) as count FROM tb_memo m WHERE m.status_memo = "selesai" AND NOT EXISTS (SELECT 1 FROM tb_document_actors da WHERE da.document_type = "Memo" AND da.document_id = m.id_memo AND da.role = "SIGNER")');

// Documents without any recipient
const emptySkRecipients = runSql('SELECT COUNT(*) as count FROM tb_surat_keluar sk WHERE sk.status_surat = "selesai" AND NOT EXISTS (SELECT 1 FROM tb_document_recipients dr WHERE dr.document_type = "SuratKeluar" AND dr.document_id = sk.id_surat_keluar) AND NOT EXISTS (SELECT 1 FROM tb_penerima_surat_keluar psk WHERE psk.surat_keluar_id = sk.id_surat_keluar) AND (sk.tujuan_surat IS NULL OR sk.tujuan_surat = "")');

// Surat Masuk without PDF file
const smNoFile = runSql('SELECT COUNT(*) as count FROM tb_surat_masuk WHERE file_surat IS NULL OR file_surat = ""');

// Overlapping active definitif assignments
const overlapDefinitif = runSql('SELECT id_jabatan, COUNT(*) as count FROM tb_jabatan_assignment WHERE type = "Definitif" AND is_active = 1 GROUP BY id_jabatan HAVING count > 1');

auditReport.pillar4_data_integrity = {
    orphan_surat_keluar_signer: orphanSkSigner,
    orphan_memo_signer: orphanMemoSigner,
    empty_sk_recipients: emptySkRecipients,
    surat_masuk_without_file: smNoFile,
    overlapping_active_definitif: overlapDefinitif
};

// ---------------- PILAR 5: SECURITY & ACCESS CONTROL ----------------
console.log('--- 5. Auditing Security & Access Control ---');
const routesPath = path.join(baseDir, 'routes', 'web.php');
let routesAnalysis = {};
if (fs.existsSync(routesPath)) {
    const rContent = fs.readFileSync(routesPath, 'utf8');
    routesAnalysis.has_auth_middleware_group = rContent.includes("middleware('auth')") || rContent.includes('middleware(["auth"');
    routesAnalysis.surat_keluar_routes_count = (rContent.match(/surat-keluar/g) || []).length;
    routesAnalysis.memo_routes_count = (rContent.match(/memo/g) || []).length;
    routesAnalysis.has_signed_routes = rContent.includes('signed');
}
auditReport.pillar5_security = routesAnalysis;

// ---------------- PILAR 6: CONTAINER & DOCUMENT ENGINE ----------------
console.log('--- 6. Auditing Container & Document Engine ---');
let containerStats = {};
try {
    containerStats.php_version = execSync('docker exec sipadi-php php -v', { encoding: 'utf8' }).split('\n')[0];
    containerStats.libreoffice_version = execSync('docker exec sipadi-php libreoffice --version', { encoding: 'utf8' }).trim();
    containerStats.tmp_usage = execSync('docker exec sipadi-php df -h /tmp', { encoding: 'utf8' }).trim();
    containerStats.tmp_file_count = execSync('docker exec sipadi-php sh -c "ls -1 /tmp | wc -l"', { encoding: 'utf8' }).trim();
} catch (e) {
    containerStats.error = e.message;
}
auditReport.pillar6_container_doc_engine = containerStats;

// ---------------- PILAR 7: MULTI-ASSIGNMENT AUDIT ----------------
console.log('--- 7. Auditing Multi-Assignment Setup ---');
const assignmentTypes = runSql('SELECT type, is_active, COUNT(*) as total FROM tb_jabatan_assignment GROUP BY type, is_active');
const totalKaryawan = runSql('SELECT COUNT(*) as total FROM tb_karyawan WHERE is_active = 1');
const totalJabatan = runSql('SELECT COUNT(*) as total FROM tb_jabatan');

auditReport.pillar7_multi_assignment = {
    assignment_distribution: assignmentTypes,
    total_active_karyawan: totalKaryawan,
    total_jabatan: totalJabatan
};

// Write raw audit data to JSON
const outJson = path.join(auditDir, 'audit_raw_results.json');
fs.writeFileSync(outJson, JSON.stringify(auditReport, null, 2), 'utf8');
console.log('=== AUDIT COMPLETE! Results saved to:', outJson);
