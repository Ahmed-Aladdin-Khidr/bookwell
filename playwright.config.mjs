import { defineConfig } from '@playwright/test';
export default defineConfig({testDir:'./tests/e2e',workers:1,retries:0,maxFailures:1,timeout:45000,use:{baseURL:process.env.BOOKWELL_BASE_URL||'http://127.0.0.1:9430',headless:true,...(process.env.BOOKWELL_BROWSER_CHANNEL==='chrome'?{channel:'chrome'}:{}),trace:'retain-on-failure'},reporter:[['list'],['html',{open:'never'}]]});
