const fs = require('fs');
const { execSync } = require('child_process');
const path = require('path');

const testDir = 'E:/Local/SIPADI/docs/alur-sistem-sipadi-enterprise/scripts/tmp_parts';
const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

// Let's create two variants of the TOC:
// Variant A: Standalone Cover Page (Page 1) + Full-Page Proposal/Skripsi TOC (Page 2)
// Variant B: Compact Header Cover + Compact Modern Proposal/Skripsi TOC on Page 1

console.log('Testing TOC layouts...');
