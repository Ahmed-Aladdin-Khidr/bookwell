import fs from 'node:fs';
import {spawnSync} from 'node:child_process';
fs.mkdirSync('performance-reports',{recursive:true});
let failed=false;
for(const [mode,config]of [['mobile','lighthouserc.cjs'],['desktop','lighthouserc.desktop.cjs']]){
 const run=spawnSync('node_modules/.bin/lhci',['autorun','--config='+config],{stdio:'inherit'});
 const destination='performance-reports/'+mode;
 if(fs.existsSync(destination))fs.rmSync(destination,{recursive:true});
 if(fs.existsSync('.lighthouseci'))fs.renameSync('.lighthouseci',destination);
 if(run.status!==0)failed=true;
}

process.exit(failed?1:0);
