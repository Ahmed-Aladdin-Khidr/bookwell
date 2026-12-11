const base=require('./lighthouserc.cjs');
base.ci.collect.settings={...base.ci.collect.settings,preset:'desktop',formFactor:'desktop',screenEmulation:{mobile:false,width:1440,height:900,deviceScaleFactor:1,disabled:false},throttling:{rttMs:40,throughputKbps:10240,cpuSlowdownMultiplier:1}};
module.exports=base;
