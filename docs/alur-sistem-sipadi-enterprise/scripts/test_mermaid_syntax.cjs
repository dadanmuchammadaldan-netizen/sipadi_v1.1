const { lampiranDiagramsData } = require('./diagrams_data_lampiran.cjs');

console.log("Checking diagrams:", lampiranDiagramsData.map(d => d.name));

const d13 = lampiranDiagramsData.find(d => d.name === '13_dfd_level_0_konteks');
const d19 = lampiranDiagramsData.find(d => d.name === '19_drd_physical_erd_database');

console.log("--- D13 CODE ---");
console.log(d13.code);
console.log("--- D19 CODE ---");
console.log(d19.code);
