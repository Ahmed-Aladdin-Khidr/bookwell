<?php
/** Signed synthetic identities, permitted only on the dedicated empty QA database. */
if(!defined('WP_CLI')||!WP_CLI||!defined('BOOKWELL_LOCAL_DEMO')||!BOOKWELL_LOCAL_DEMO||!preg_match('/^bookwell_clinic_ci_[a-f0-9]{12}$/',DB_NAME)){throw new RuntimeException('Dedicated synthetic QA database required.');}
$root=$args[0];$output=$args[1];$project='demo-bookwell-ci';$run=$args[2]??'default';if(!preg_match('/^[a-z0-9-]{1,24}$/',$run)){throw new RuntimeException('Invalid synthetic run ID');}
if(!class_exists('\Bookwell\Clinic\Api')){throw new RuntimeException('Clinic plugin is not active.');}
$key=openssl_pkey_new(array('private_key_bits'=>2048));openssl_pkey_export($key,$private);$public=openssl_pkey_get_details($key)['key'];
file_put_contents(WP_PLUGIN_DIR.'/bookwell-clinic/firebase.json',wp_json_encode(array('projectId'=>$project,'apiKey'=>'synthetic-test-only','authDomain'=>'localhost','appId'=>'synthetic-test-only','messagingSenderId'=>'123456789')));
set_transient('bw_clinic_google_certs',array('fixture'=>$public),3600);
function bw_fixture_call($actor,$method,$route,$data=array()){$r=new WP_REST_Request($method,'/bookwell-clinic/v1/'.$route);$r->set_header('origin',home_url());$r->set_header('authorization','Bearer '.$actor['token']);$r->set_header('Content-Type','application/json');$r->set_body(wp_json_encode($data));$response=rest_do_request($r);if($response->get_status()>=400){throw new RuntimeException('Fixture API failed: '.$route.' '.$response->get_status());}return $response->get_data();}
$actors=array();
foreach(array('dentist'=>'Dentist QA','patient'=>'Patient QA','receptionist'=>'Reception QA','other'=>'Other patient QA')as$role=>$name){$claims=array('aud'=>$project,'iss'=>'https://securetoken.google.com/'.$project,'sub'=>'synthetic-'.$role.'-'.$run,'iat'=>time()-5,'auth_time'=>time()-5,'exp'=>time()+3600,'email'=>$role.'@example.invalid','email_verified'=>true,'name'=>$name,'firebase'=>array('sign_in_provider'=>'password'));
 $token=\Firebase\JWT\JWT::encode($claims,$private,'RS256','fixture');$actors[$role]=array('token'=>$token,'name'=>$name,'email'=>$claims['email']);$account=bw_fixture_call($actors[$role],'POST','session');$actors[$role]['id']=$account['user']['id'];}
$clinic=bw_fixture_call($actors['dentist'],'POST','clinics',array('name'=>'QA Dental Clinic','timezone'=>'Africa/Cairo','request_id'=>'synthetic-ui-clinic-'.$run));
foreach(array('patient','other')as$role){bw_fixture_call($actors[$role],'POST','join/'.$clinic['slug']);}
if(!\Bookwell\Clinic\Store::membership($clinic['clinic_id'],$actors['receptionist']['id'])){$invite=bw_fixture_call($actors['dentist'],'POST','clinics/'.$clinic['clinic_id'].'/invites',array('email'=>$actors['receptionist']['email'],'role'=>'receptionist'));bw_fixture_call($actors['receptionist'],'POST','invite/accept',array('token'=>$invite['token']));}
file_put_contents($output,wp_json_encode(array('actors'=>$actors,'clinic'=>$clinic,'base'=>home_url())));chmod($output,0600);WP_CLI::success('Synthetic UI identities and clinic ready; no credentials printed.');
