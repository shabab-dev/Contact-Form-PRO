//console.log('Hello on console');
/*
const frmWrapper = document.querySelector('#cfpro-form');

if(frmWrapper){
    frmWrapper.addEventListener('submit', async function(event){
        event.preventDefault();
        
        const formData = new FormData(this);
        formData.append('action','cfp_frnt_submission');
        formData.append('nonce',cfpro.contactNonce);
        const response = await fetch(cfpro.ajax_url,{
            method: 'POST',
            body: formData
        });

        const resultDiv = document.querySelector('#cfpro-form-result');
        const data = await response.json();

        if(data.success){
            resultDiv.innerHTML = '<p>'+data.data+'</p>';
            this.reset();
        }else{
            resultDiv.innerHTML = '<p>'+data.data+'</p>';
        }
    });
}
*/

const frmWrapper = document.querySelector('#cfpro-form');

if(frmWrapper){
    frmWrapper.addEventListener('submit', async function(event){
        event.preventDefault();

        const formData = new FormData(this);

        formData.append('action', 'cfp_frnt_submission');
        // nonce already exists as hidden field, but override to be safe:
        formData.append('nonce', cfpro.contactNonce);

        const response = await fetch(cfpro.ajax_url, {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        // YOUR UPDATED RESULT DIV
        const resultDiv = document.querySelector('#cfpro-form-result');

        if(resultDiv){
            if(data.success){
                this.reset();
                setTimeout(() => {
                    Swal.fire({
                        title: `${data.data}`,
                        icon: "success"
                    });
                }, 1000);

            } else {
                setTimeout(() => {
                    Swal.fire({
                        title: `${data.data}`,
                        icon: "error"
                    });
                }, 1000);

            }
        }
       
    });
}


