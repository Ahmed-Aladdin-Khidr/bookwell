// Do not remove clinic records when Firebase rejects a stale login or cancelled identity action.
export async function deleteAccount({prepare,deleteIdentity,confirm,cancel}){
 await prepare();
 try{await deleteIdentity();}catch(error){await cancel().catch(()=>{});throw error;}
 try{await confirm();}catch(error){error.identityDeleted=true;throw error;}
}
