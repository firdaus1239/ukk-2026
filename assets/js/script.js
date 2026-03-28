// Modal edit feedback handler
document.addEventListener('DOMContentLoaded', function(){
    var editModal = document.getElementById('editModal');
    if(editModal){
        editModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var id = button.getAttribute('data-id');
            var status = button.getAttribute('data-status');
            var feedback = button.getAttribute('data-feedback') || '';
            
            document.getElementById('modal_id').value = id;
            document.getElementById('modal_status').value = status || 'Menunggu';
            document.getElementById('modal_feedback').value = feedback;
        });
    }
    
    var form = document.getElementById('editForm');
    if(form){
        form.addEventListener('submit', function(e){
            e.preventDefault();
            
            if(!confirm('Yakin ingin menyimpan perubahan?')) return;
            
            var fd = new FormData(form);
            
            // Disable submit button to prevent double submit
            var submitBtn = form.querySelector('button[type="submit"]');
            var originalText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';
            
            // send via fetch ke API endpoint
            fetch('api_update_report.php', {
                method: 'POST',
                body: fd,
                credentials: 'same-origin'
            }).then(function(res){
                // Check if response is ok
                if(!res.ok) {
                    throw new Error('HTTP ' + res.status + ': ' + res.statusText);
                }
                return res.json();
            }).then(function(json){
                if(json.success){
                    // update row in table
                    var row = document.querySelector('tr[data-id="'+json.id+'"]');
                    if(row){
                        var cells = row.querySelectorAll('td');
                        if(cells.length >= 6){
                            cells[4].innerText = json.status;
                            cells[5].innerText = json.feedback || '-';
                        }
                    }
                    
                    // close modal
                    if(editModal) {
                        var bsModal = bootstrap.Modal.getInstance(editModal);
                        if(bsModal) bsModal.hide();
                    }
                    
                    // show success message
                    var a = document.createElement('div');
                    a.className = 'alert alert-success alert-dismissible fade show';
                    a.innerHTML = '<strong>Berhasil!</strong> ' + (json.message || 'Perubahan telah disimpan.') + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
                    var container = document.querySelector('.container');
                    if(container) {
                        container.insertBefore(a, container.firstChild);
                        setTimeout(function(){ a.remove(); }, 3000);
                    }
                } else {
                    var msg = (json.errors || []).join(' ') || 'Gagal menyimpan perubahan.';
                    alert(msg);
                }
            }).catch(function(err){
                console.error('Fetch Error:', err);
                alert('Error: ' + err.message + '\n\nLihat browser console (F12) untuk detail.');
            }).finally(function(){
                // Re-enable submit button
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            });
        });
    }
});
