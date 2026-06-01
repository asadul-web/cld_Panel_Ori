<script>
function normal_modalize(title, body)
	{
	    $(".normal-modalize").modal({
            backdrop: 'static',
            keyboard: false  // to prevent closing with Esc button (if you want this too)
        })
        $(".normal-modalize").modal('show');
		$(".normal-modal-title").text(title);
		$(".normal-modal-error").html('');
		$(".normal-modal-html").html(body);
	}

function normalMessage(type,title,message)
	{
		$(".normal-modal-body > .normal-modal-error").html('').append('<div class="alert alert-'+type+' alert-has-icon"><div class="alert-icon"><i class="far fa-lightbulb"></i></div><div class="alert-body"><div class="alert-title">'+title+'</div>'+message+'</div></div>').slideDown();
	}

function viField(label, value, readOnly, name) {
    var roAttr = readOnly ? ' readonly' : '';
    var nameAttr = name ? ' name="'+name+'"' : '';
    var idAttr = name ? ' id="vf-'+name+'"' : '';
    return '<div style="display:flex;align-items:flex-end;gap:8px;margin-bottom:10px;">'
        + '<fieldset style="flex:1;border:2px solid #5916bf;border-radius:3px;padding:4px 12px 10px 12px;margin:0;">'
        + '<legend style="color:#5916bf;font-size:11px;font-weight:600;padding:0 4px;margin:0;width:auto;">'+label+'</legend>'
        + '<input type="text" value="'+value+'"'+roAttr+nameAttr+idAttr+' style="border:none;outline:none;width:100%;font-size:14px;color:#333;background:transparent;padding:2px 0 0 0;">'
        + '</fieldset></div>';
}

function viNumber(label, value, name) {
    return '<div style="display:flex;align-items:flex-end;gap:8px;margin-bottom:10px;">'
        + '<fieldset style="flex:1;border:2px solid #5916bf;border-radius:3px;padding:4px 12px 10px 12px;margin:0;">'
        + '<legend style="color:#5916bf;font-size:11px;font-weight:600;padding:0 4px;margin:0;width:auto;">'+label+'</legend>'
        + '<input type="number" value="'+value+'" name="'+name+'" id="vf-'+name+'" min="0" required style="border:none;outline:none;width:100%;font-size:14px;color:#333;background:transparent;padding:2px 0 0 0;">'
        + '</fieldset></div>';
}

function viSelect(label, id, name, optionsHtml) {
    return '<div style="margin-bottom:10px;">'
        + '<fieldset style="border:2px solid #5916bf;border-radius:3px;padding:4px 12px 10px 12px;margin:0;">'
        + '<legend style="color:#5916bf;font-size:11px;font-weight:600;padding:0 4px;margin:0;width:auto;">'+label+'</legend>'
        + '<select class="select2" id="'+id+'" name="'+name+'" style="border:none;outline:none;width:100%;font-size:14px;color:#333;background:transparent;padding:2px 0 0 0;">'+optionsHtml+'</select>'
        + '</fieldset></div>';
}

function view_info(u) {
	$.ajax({
        url: "{$base_url}serverside/data/get_userinfo.php",
        data: "uid="+u,
        type: "GET",
        dataType: "JSON",
		cache: false,
        success: function(data)
        {
            var viRow = function(labelText, value, icon, btnClass, btnAttrs) {
                var attrs = btnAttrs || '';
                return '<div style="display:flex;align-items:flex-end;gap:8px;margin-bottom:10px;">'
                    + '<fieldset style="flex:1;border:2px solid #5916bf;border-radius:3px;padding:4px 12px 10px 12px;margin:0;">'
                    + '<legend style="color:#5916bf;font-size:11px;font-weight:600;padding:0 4px;margin:0;width:auto;">' + labelText + '</legend>'
                    + '<input type="text" value="' + value + '" readonly style="border:none;outline:none;width:100%;font-size:14px;color:#333;background:transparent;padding:2px 0 0 0;">'
                    + '</fieldset>'
                    + '<button type="button" class="btn btn-primary ' + btnClass + '" ' + attrs + ' style="border-radius:3px;width:46px;height:46px;padding:0;font-size:15px;flex-shrink:0;display:flex;align-items:center;justify-content:center;">'
                    + '<i class="' + icon + '"></i></button>'
                    + '</div>';
            };
            var template_html =
                '<div class="card profile-widget" style="margin-bottom:8px;border:none;box-shadow:none;">'
                + '<div class="profile-widget-header">'
                + data.upic
                + '<div class="profile-widget-items">'
                + '<div class="profile-widget-item"><div class="profile-widget-item-label">Normal</div><div class="profile-widget-item-value">'+data.dnormal+'</div></div>'
                + '<div class="profile-widget-item"><div class="profile-widget-item-label">Bulk</div><div class="profile-widget-item-value">'+data.dbulk+'</div></div>'
                + '<div class="profile-widget-item"><div class="profile-widget-item-label">Trial</div><div class="profile-widget-item-value">'+data.dtrial+'</div></div>'
                + '<div class="profile-widget-item"><div class="profile-widget-item-label">Reseller</div><div class="profile-widget-item-value">'+data.dreseller+'</div></div>'
                + '</div></div>'
                + '<div class="profile-widget-description"><span>'+data.bio+'</span></div>'
                + '</div>'
                + '<hr style="margin:4px 0 12px 0;">'
                + viRow('Username', data.username, 'fas fa-trash',  'btn-modal-deletereseller', 'data-id="'+u+'" data-username="'+data.username+'"')
                + viRow('Password', data.userpass,  'fas fa-pen',    'btn-modal-changepassword',  'data-id="'+u+'" data-username="'+data.username+'"')
                + viRow('Credit',   data.credits,   'fas fa-coins',  'btn-modal-editcredit',      'data-id="'+u+'"')
                + viRow('Status',   data.account_status, 'fas fa-lock', 'btn-modal-blockreseller','data-id="'+u+'" data-username="'+data.username+'" data-freezestatus="'+data.freezestatus+'"')
                {if $user_id_2=='1' || $user_level_2=='superadmin'}
                + viRow('Upline',   data.upline,    'fas fa-user',   'btn-modal-changeupline',    'data-id="'+u+'" data-username="'+data.username+'"')
                {/if}
                + '<div class="form-group"><button type="button" class="btn btn-success btn-lg btn-block btn-copy" data-clipboard-text="Reseller Details&#10;&#10;Username : '+data.username+'&#10;Password : '+data.userpass+'&#10;Credits : '+data.credits+'&#10;URL Link : {$base_url}login"><i class="far fa-copy mr-2"></i>Copy Details</button></div>'
                + '<div class="form-group"><button type="button" class="btn btn-danger btn-lg btn-block" onclick="$(\'.normal-modalize\').modal(\'hide\')">Cancel</button></div>';
			normal_modalize('Details', template_html);
        },
        error: function (jqXHR, textStatus, errorThrown)
        {
            Swal.fire({
                        title: "Error",
                        icon: "error",
                        html: "Failed getting data from ajax.<br><b></b>",
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        customClass: {
                            confirmButton: 'btn-primary'
                        },
                        timer: 3000,
                        timerProgressBar: true,
                        didOpen: () => {
                            Swal.showLoading();
                            const timer = Swal.getPopup().querySelector("b");
                            timerInterval = setInterval(() => {
                                timer.textContent = `${
                                    Swal.getTimerLeft()
                                }`;
                            }, 100);
                        },
                        willClose: () => {
                            clearInterval(timerInterval);
                        }
                    }).then((result) => {
                        if (result.dismiss === Swal.DismissReason.timer) {
                            location.reload()
                        }
                    });
        },
        complete: function(){

		}
    });
}

function user_option(u) {
	$.ajax({
        url: "{$base_url}serverside/data/get_reselleroption.php",
        data: "uid="+u,
        type: "GET",
        dataType: "JSON",
		cache: false,
        success: function(data)
        {
			var template_html = '<div class="form-group">'
                            		+ '<button type="submit" class="btn btn-primary btn-lg btn-block btn-modal-editcredit" data-id="'+u+'" tabindex="4">Edit Credit</button>'
                            		+ '<button type="submit" class="btn btn-primary btn-lg btn-block btn-modal-changepassword" data-id="'+u+'" data-username="'+data.username+'" tabindex="4">Change Password</button>'
                            		+ '<button type="submit" class="btn btn-primary btn-lg btn-block btn-modal-blockreseller" data-id="'+u+'" data-username="'+data.username+'" tabindex="4">Block Reseller</button>'
                            		+ '<button type="submit" class="btn btn-danger btn-lg btn-block btn-modal-deletereseller" data-id="'+u+'" data-username="'+data.username+'" tabindex="4">Delete Reseller</button>'
                            		+ '<button type="button" class="btn btn-danger btn-lg btn-block" onclick="view_info('+u+')">Cancel</button>'
                            		+ '</div>';
			normal_modalize('Actions', template_html);
        },
        error: function (jqXHR, textStatus, errorThrown)
        {
            Swal.fire({
                        title: "Error",
                        icon: "error",
                        html: "Failed getting data from ajax.<br><b></b>",
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        customClass: {
                            confirmButton: 'btn-primary'
                        },
                        timer: 3000,
                        timerProgressBar: true,
                        didOpen: () => {
                            Swal.showLoading();
                            const timer = Swal.getPopup().querySelector("b");
                            timerInterval = setInterval(() => {
                                timer.textContent = `${
                                    Swal.getTimerLeft()
                                }`;
                            }, 100);
                        },
                        willClose: () => {
                            clearInterval(timerInterval);
                        }
                    }).then((result) => {
                        if (result.dismiss === Swal.DismissReason.timer) {
                            location.reload()
                        }
                    });
        },
        complete: function(){

		}
    });
}
    
function getResellerData() {
	$.ajax({
        url: "{$base_url}serverside/data/get_myinfo.php",
        type: "GET",
        dataType: "JSON",
		cache: false,
        success: function(data)
        {
            {if $user_id_2 != 1 || $user_level_2 != 'superadmin'}
    			if (data.mycredit < 5) {
                    $(".accountalert").html(`<div class="alert alert-warning alert-has-icon">
                          <div class="alert-icon"><i class="far fa-lightbulb"></i></div>
                          <div class="alert-body">
                            <div class="alert-title">Ohh no!</div>
                            Your remaining credit balance is getting low, Please contact your upline if you wish to reload.
                          </div>
                        </div>`)
                } else {
                    $(".accountalert").html('')
                }
            {/if}
            $(".profile-username").val(data.myusername)
            $(".profile-credits").val(data.mycredit)
            $(".profile-upline").val(data.myupline)
        },
        error: function (jqXHR, textStatus, errorThrown)
        {
            Swal.fire({
                        title: "Error",
                        icon: "error",
                        html: "Failed getting data from ajax.<br><b></b>",
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        customClass: {
                            confirmButton: 'btn-primary'
                        },
                        timer: 3000,
                        timerProgressBar: true,
                        didOpen: () => {
                            Swal.showLoading();
                            const timer = Swal.getPopup().querySelector("b");
                            timerInterval = setInterval(() => {
                                timer.textContent = `${
                                    Swal.getTimerLeft()
                                }`;
                            }, 100);
                        },
                        willClose: () => {
                            clearInterval(timerInterval);
                        }
                    }).then((result) => {
                        if (result.dismiss === Swal.DismissReason.timer) {
                            location.reload()
                        }
                    });
        },
        complete: function(){

		}
    });
}
	
$('document').ready(function()
{
    
    function resellerTable() {
        $.fn.dataTable.ext.errMode = function() {
            Swal.fire({
                title: 'Error',
                icon: 'error',
                text: 'Failed getting table data from ajax.',
                timer: 3000
            });
        };
    	$('.table-listreseller').DataTable({
    	    responsive: true,
            processing: false,
            serverSide: true,
            deferRender: true,
            ajax: {
                url: "/reseller-serverside",
                type: "POST",
                error: function() {}
            },
            language: {
                infoFiltered: ""
            },
            order: [[ 0, 'desc' ]],
            columnDefs: [
                {
                  width: '20%',
                  targets: 0,
                },
                {
                  width: '20%',
                  targets: 1,
                },
                {
                  width: '20%',
                  targets: 2,
                },
                {
                  width: '20%',
                  targets: 3,
                },
                {
                  width: '20%',
                  targets: 4,
                },
                {
                  orderable: false,
                  targets: [1, 2, 3],
                },
            ],
    	});
    }
    
    function reinitializeTable() {
        if ($.fn.DataTable.isDataTable('.table-listreseller')) {
          $('.table-listreseller').DataTable().clear().destroy();
        }
    }
    
    resellerTable()
    getResellerData()
    
    //Edit Credit
    $(".normal-modalize").on("click", ".btn-modal-editcredit", function(e)
	{
		var userid = $(this).data("id");
		$.ajax({
            url: "{$base_url}serverside/data/get_creditinfo.php",
            data: "uid="+userid,
            type: "GET",
            dataType: "JSON",
    		cache: false,
            success: function(data)
            {
                var template_html = '<form class="editcreditform" autocomplete="off">'
                    + '<input type="hidden" name="_key" value="{$firenet_encrypt}">'
                    + '<input type="hidden" name="id" value="'+userid+'">'
                    + '<input type="hidden" name="submitted" value="edit_credit">'
                    + viField('Your Credit', data.mycredit, true, '')
                    + viField('Client Credit', data.clientcredit, true, '')
                    + viNumber('Amount', '0', 'creditamount')
                    + viSelect('Type', 'credittype', 'credittype', '<option value="add">Add</option><option value="deduct">Deduct</option>')
                    + '<div class="form-group mt-3"><button type="submit" class="btn btn-primary btn-lg btn-block btn-editcredit" id="btn-editcredit" tabindex="4">Confirm</button></div>'
                    + '<div class="form-group"><button type="button" class="btn btn-danger btn-lg btn-block" onclick="view_info('+userid+')">Cancel</button></div>'
                    + '</form>';
        		normal_modalize('Edit Credits', template_html);
        		
        		$('#credittype').select2({
                    dropdownParent: $('.normal-modalize')
                });
        		
        		var $form1 = $('.editcreditform');
                	$form1.ajaxForm({
                		type: "POST",
                		url: "{$base_url}serverside/forms/reseller/edit_credit.php",
                		data: $form1.serialize(),
                		dataType: "JSON",
        		        cache: false,
                		beforeSend: function() {
                			$("#btn-editcredit").addClass("btn-progress");
                		},
                		success: function(data){
                			if(data.response == 1){
            					$(".editcreditform").remove();
            					$(".normal-modalize").modal('hide');
            					Swal.fire({ title: "Success", html: data.msg, icon: "success", allowOutsideClick: false });
            				}
            				if(data.response == 2){
            					normalMessage('danger','Error', data.msg);
            				}
            				if(data.response == 3){
            					normalMessage('danger','Error', data.errormsg);
            				}
                		},
                		error: function(jqXHR, textStatus, errorThrown) {
                			Swal.fire({
                                title: "Error",
                                icon: "error",
                                html: "Failed getting data from ajax.<br><b></b>",
                                allowOutsideClick: false,
                                allowEscapeKey: false,
                                customClass: {
                                    confirmButton: 'btn-primary'
                                },
                                timer: 3000,
                                timerProgressBar: true,
                                didOpen: () => {
                                    Swal.showLoading();
                                    const timer = Swal.getPopup().querySelector("b");
                                    timerInterval = setInterval(() => {
                                        timer.textContent = `${
                                            Swal.getTimerLeft()
                                        }`;
                                    }, 100);
                                },
                                willClose: () => {
                                    clearInterval(timerInterval);
                                }
                            }).then((result) => {
                                if (result.dismiss === Swal.DismissReason.timer) {
                                    location.reload()
                                }
                            });
                		},
                		complete: function(){
                			$('.table-listreseller').DataTable().ajax.reload();
            				$("#btn-editcredit").removeClass("btn-progress");
                		}
                	});
            },
            error: function (jqXHR, textStatus, errorThrown)
            {
                Swal.fire({
                        title: "Error",
                        icon: "error",
                        html: "Failed getting data from ajax.<br><b></b>",
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        customClass: {
                            confirmButton: 'btn-primary'
                        },
                        timer: 3000,
                        timerProgressBar: true,
                        didOpen: () => {
                            Swal.showLoading();
                            const timer = Swal.getPopup().querySelector("b");
                            timerInterval = setInterval(() => {
                                timer.textContent = `${
                                    Swal.getTimerLeft()
                                }`;
                            }, 100);
                        },
                        willClose: () => {
                            clearInterval(timerInterval);
                        }
                    }).then((result) => {
                        if (result.dismiss === Swal.DismissReason.timer) {
                            location.reload()
                        }
                    });
            },
            complete: function(){

    		}
        });
	})
	
	//Change Password
    $(".normal-modalize").on("click", ".btn-modal-changepassword", function(e)
	{
		var userid = $(this).data("id");

		var template_html = '<form class="changepassword" method="post" autocomplete="off">'
					+ '<input type="hidden" name="_key" value="{$firenet_encrypt}">'
					+ '<input type="hidden" name="id" value="'+userid+'">'
					+ '<input type="hidden" name="submitted" value="change_password">'
					+ viField('New Password', '', false, 'newpassword')
					+ '<div class="form-group mt-3"><button type="submit" class="btn btn-primary btn-lg btn-block btn-changepass" id="btn-changepass" tabindex="4">Confirm</button></div>'
					+ '<div class="form-group"><button type="button" class="btn btn-danger btn-lg btn-block" onclick="view_info('+userid+')">Cancel</button></div>'
					+ '</form>';
		normal_modalize('Change Password', template_html);
		
		var $form = $('.changepassword');
        	$form.ajaxForm({
        		type: "POST",
        		url: "{$base_url}serverside/forms/reseller/change_password.php",
        		data: $form.serialize(),
        		dataType: "JSON",
		        cache: false,
        		beforeSend: function() {
        			$("#btn-changepass").addClass("btn-progress");
        		},
        		success: function(data){
        			if(data.response == 1){
    					$(".changepassword").trigger("reset");
    					$(".changepassword").remove();
    					$(".normal-modalize").modal('hide');
    					Swal.fire({ title: "Success", html: data.msg, icon: "success", allowOutsideClick: false });
    				}
    				if(data.response == 2){
    					normalMessage('danger','Error', data.msg);
    				}
    				if(data.response == 3){
    					normalMessage('danger','Error', data.errormsg);
    				}
        		},
        		error: function(jqXHR, textStatus, errorThrown) {
        			Swal.fire({
                        title: "Error",
                        icon: "error",
                        html: "Failed getting data from ajax.<br><b></b>",
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        customClass: {
                            confirmButton: 'btn-primary'
                        },
                        timer: 3000,
                        timerProgressBar: true,
                        didOpen: () => {
                            Swal.showLoading();
                            const timer = Swal.getPopup().querySelector("b");
                            timerInterval = setInterval(() => {
                                timer.textContent = `${
                                    Swal.getTimerLeft()
                                }`;
                            }, 100);
                        },
                        willClose: () => {
                            clearInterval(timerInterval);
                        }
                    }).then((result) => {
                        if (result.dismiss === Swal.DismissReason.timer) {
                            location.reload()
                        }
                    });
        		},
        		complete: function(){
        			$('.table-listreseller').DataTable().ajax.reload();
    				$("#btn-changepass").removeClass("btn-progress");
        		}
        	});
	})
	
	//Block Reseller
    $(".normal-modalize").on("click", ".btn-modal-blockreseller", function(e)
	{
		var userid = $(this).data("id");
		var blockstatus = $(this).data("freezestatus");
		$.ajax({
            url: "{$base_url}serverside/data/get_userinfo.php",
            data: "uid="+userid,
            type: "GET",
            dataType: "JSON",
    		cache: false,
            success: function(data)
            {
    			var template_html = '<form class="blockreseller" autocomplete="off">'
                        		+ '<input type="hidden" name="_key" value="{$firenet_encrypt}">'
                        		+ '<input type="hidden" name="id" value="'+userid+'">'
                        		+ '<input type="hidden" name="submitted" value="block_user">'
                        		+ '<input type="hidden" name="confirmblock" value="'+data.confirmblock+'">'
                        		+ '<p class="text-center">Do you want to '+data.proceedblock+' <code>'+data.username+'</code>?</p>'
                        						+ '<div class="form-group"><button type="submit" class="btn btn-primary btn-lg btn-block btn-blockreseller" id="btn-blockreseller" tabindex="4">Confirm</button></div>'
						+ '<div class="form-group"><button type="button" class="btn btn-danger btn-lg btn-block" onclick="view_info('+userid+')">Cancel</button></div>'
                        		+ '</form>';
        		normal_modalize(blockstatus +' Reseller', template_html);
        		
        		var $form = $('.blockreseller');
                	$form.ajaxForm({
                		type: "POST",
                		url: "{$base_url}serverside/forms/reseller/block_reseller.php",
                		data: $form.serialize(),
                		dataType: "JSON",
        		        cache: false,
                		beforeSend: function() {
                			$("#btn-blockreseller").addClass("btn-progress");
                		},
                		success: function(data){
                			if(data.response == 1){
            					$(".blockreseller").remove();
            					$(".normal-modalize").modal('hide');
            					Swal.fire({ title: "Success", html: data.msg, icon: "success", allowOutsideClick: false });
            				}
            				if(data.response == 2){
            					normalMessage('danger','Error', data.msg);
            				}
            				if(data.response == 3){
            					normalMessage('danger','Error', data.errormsg);
            				}
                		},
                		error: function(jqXHR, textStatus, errorThrown) {
                			Swal.fire({
                                title: "Error",
                                icon: "error",
                                html: "Failed getting data from ajax.<br><b></b>",
                                allowOutsideClick: false,
                                allowEscapeKey: false,
                                customClass: {
                                    confirmButton: 'btn-primary'
                                },
                                timer: 3000,
                                timerProgressBar: true,
                                didOpen: () => {
                                    Swal.showLoading();
                                    const timer = Swal.getPopup().querySelector("b");
                                    timerInterval = setInterval(() => {
                                        timer.textContent = `${
                                            Swal.getTimerLeft()
                                        }`;
                                    }, 100);
                                },
                                willClose: () => {
                                    clearInterval(timerInterval);
                                }
                            }).then((result) => {
                                if (result.dismiss === Swal.DismissReason.timer) {
                                    location.reload()
                                }
                            });
                		},
                		complete: function(){
                			$('.table-listreseller').DataTable().ajax.reload();
            				$(".blockreseller").remove();
            				$("#btn-blockreseller").removeClass("btn-progress");
                		}
                	});
            },
            error: function (jqXHR, textStatus, errorThrown)
            {
                Swal.fire({
                        title: "Error",
                        icon: "error",
                        html: "Failed getting data from ajax.<br><b></b>",
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        customClass: {
                            confirmButton: 'btn-primary'
                        },
                        timer: 3000,
                        timerProgressBar: true,
                        didOpen: () => {
                            Swal.showLoading();
                            const timer = Swal.getPopup().querySelector("b");
                            timerInterval = setInterval(() => {
                                timer.textContent = `${
                                    Swal.getTimerLeft()
                                }`;
                            }, 100);
                        },
                        willClose: () => {
                            clearInterval(timerInterval);
                        }
                    }).then((result) => {
                        if (result.dismiss === Swal.DismissReason.timer) {
                            location.reload()
                        }
                    });
            },
            complete: function(){
    
    		}
        });
	})
    
    //Reseller Delete
    $(".normal-modalize").on("click", ".btn-modal-deletereseller", function(e)
	{
		var userid = $(this).data("id");
		var username = $(this).data("username");

		var template_html = '<form class="deletereseller" autocomplete="off">'
                        		+ '<input type="hidden" name="_key" value="{$firenet_encrypt}">'
                        		+ '<input type="hidden" name="id" value="'+userid+'">'
                        		+ '<input type="hidden" name="submitted" value="delete_user">'
                        		+ viField('Username', username, true, '')
                        		+ '<div class="form-group mt-3"><button type="submit" class="btn btn-primary btn-lg btn-block btn-deletereseller" id="btn-deletereseller" tabindex="4">Confirm</button></div>'
							+ '<div class="form-group"><button type="button" class="btn btn-danger btn-lg btn-block" onclick="view_info('+userid+')">Cancel</button></div>'
                        		+ '</form>';
		normal_modalize('Delete Reseller', template_html);
		
		var $form = $('.deletereseller');
        	$form.ajaxForm({
        		type: "POST",
        		url: "{$base_url}serverside/forms/reseller/delete_reseller.php",
        		data: $form.serialize(),
        		dataType: "JSON",
		        cache: false,
        		beforeSend: function() {
        			$("#btn-deletereseller").addClass("btn-progress");
        		},
        		success: function(data){
        			if(data.response == 1){
    					$(".deletereseller").remove();
    					$(".normal-modalize").modal('hide');
    					Swal.fire({ title: "Success", html: data.msg, icon: "success", allowOutsideClick: false });
    				}
    				if(data.response == 2){
    					normalMessage('danger','Error', data.msg);
    				}
    				if(data.response == 3){
    					normalMessage('danger','Error', data.errormsg);
    				}
        		},
        		error: function(jqXHR, textStatus, errorThrown) {
        			Swal.fire({
                        title: "Error",
                        icon: "error",
                        html: "Failed getting data from ajax.<br><b></b>",
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        customClass: {
                            confirmButton: 'btn-primary'
                        },
                        timer: 3000,
                        timerProgressBar: true,
                        didOpen: () => {
                            Swal.showLoading();
                            const timer = Swal.getPopup().querySelector("b");
                            timerInterval = setInterval(() => {
                                timer.textContent = `${
                                    Swal.getTimerLeft()
                                }`;
                            }, 100);
                        },
                        willClose: () => {
                            clearInterval(timerInterval);
                        }
                    }).then((result) => {
                        if (result.dismiss === Swal.DismissReason.timer) {
                            location.reload()
                        }
                    });
        		},
        		complete: function(){
        			$('.table-listreseller').DataTable().ajax.reload();
    				$("#btn-deletereseller").removeClass("btn-progress");
        		}
        	});
	})
	//Change Upline
    $(".normal-modalize").on("click", ".btn-modal-changeupline", function(e)
	{
		var userid = $(this).data("id");
		var username = $(this).data("username");
		$.ajax({
            url: "{$base_url}serverside/data/get_uplines_list.php",
            data: "uid="+userid,
            type: "GET",
            dataType: "JSON",
    		cache: false,
            success: function(data)
            {
    			var options = '<option value="">Select Upline</option>';
    			for(var i=0; i<data.uplines.length; i++){
    				options += '<option value="'+data.uplines[i].id+'">'+data.uplines[i].name+'</option>';
    			}
    			var template_html = '<form class="changeuplineform" method="post" autocomplete="off">'
    							+ '<input type="hidden" name="_key" value="{$firenet_encrypt}">'
    							+ '<input type="hidden" name="id" value="'+userid+'">'
    							+ '<input type="hidden" name="submitted" value="change_upline">'
    							+ viSelect('New Upline', 'new_upline', 'new_upline', options)
    							+ '<div class="form-group mt-3"><button type="submit" class="btn btn-primary btn-lg btn-block btn-changeupline" id="btn-changeupline" tabindex="4">Confirm</button></div>'
    							+ '<div class="form-group"><button type="button" class="btn btn-danger btn-lg btn-block" onclick="view_info('+userid+')">Cancel</button></div>'
    							+ '</form>';
    			normal_modalize('Edit Upline', template_html);
    			$('#new_upline').select2({ dropdownParent: $('.normal-modalize') });
    			var $form = $('.changeuplineform');
    			$form.ajaxForm({
    				type: "POST",
    				url: "{$base_url}serverside/forms/user/change_upline.php",
    				dataType: "JSON", cache: false,
    				beforeSend: function() { $("#btn-changeupline").addClass("btn-progress"); },
    				success: function(data){
    					if(data.response == 1){ $(".changeuplineform").remove(); $(".normal-modalize").modal('hide'); Swal.fire({ title: "Success", html: data.msg, icon: "success", allowOutsideClick: false }); }
    					if(data.response == 2){ Swal.fire({ title: "Failed", html: data.msg, icon: "error", allowOutsideClick: false }); }
    					if(data.response == 3){ Swal.fire({ title: "Failed", html: data.errormsg, icon: "error", allowOutsideClick: false }); }
    				},
    				error: function() {},
    				complete: function(){
    					$('.table-listreseller').DataTable().ajax.reload();
    					$("#btn-changeupline").removeClass("btn-progress");
    				}
    			});
            }
        });
	})

	function getD(){
        $.ajax({
            url: "{$base_url}serverside/data/get_data.php",
            type: "GET",
            dataType: "JSON",
        	cache: false,
            success: function(data)
            {
        		if(data.response == 1){
       
                }
                if(data.response == 2){
                	Swal.fire({
                        title: "Error",
                        icon: "error",
                        html: data.licmsg,
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        customClass: {
                            confirmButton: 'btn-primary'
                        },
                        timer: 5000,
                        timerProgressBar: true,
                        didOpen: () => {
                            Swal.showLoading();
                            const timer = Swal.getPopup().querySelector("b");
                            timerInterval = setInterval(() => {
                                timer.textContent = `${
                                    Swal.getTimerLeft()
                                }`;
                            }, 100);
                        },
                        willClose: () => {
                            clearInterval(timerInterval);
                        }
                    }).then((result) => {
                        if (result.dismiss === Swal.DismissReason.timer) {
                            location.reload()
                        }
                    });
                }
                if(data.response == 3){
                	Swal.fire({
                        title: "Error",
                        icon: "error",
                        html: data.licmsg,
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        customClass: {
                            confirmButton: 'btn-primary'
                        },
                        timer: 5000,
                        timerProgressBar: true,
                        didOpen: () => {
                            Swal.showLoading();
                            const timer = Swal.getPopup().querySelector("b");
                            timerInterval = setInterval(() => {
                                timer.textContent = `${
                                    Swal.getTimerLeft()
                                }`;
                            }, 100);
                        },
                        willClose: () => {
                            clearInterval(timerInterval);
                        }
                    }).then((result) => {
                        if (result.dismiss === Swal.DismissReason.timer) {
                            location.reload()
                        }
                    });
                }
            },
            error: function (jqXHR, textStatus, errorThrown)
            {
                Swal.fire({
                        title: "Error",
                        icon: "error",
                        html: "Failed getting data from ajax.<br><b></b>",
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        customClass: {
                            confirmButton: 'btn-primary'
                        },
                        timer: 3000,
                        timerProgressBar: true,
                        didOpen: () => {
                            Swal.showLoading();
                            const timer = Swal.getPopup().querySelector("b");
                            timerInterval = setInterval(() => {
                                timer.textContent = `${
                                    Swal.getTimerLeft()
                                }`;
                            }, 100);
                        },
                        willClose: () => {
                            clearInterval(timerInterval);
                        }
                    }).then((result) => {
                        if (result.dismiss === Swal.DismissReason.timer) {
                            location.reload()
                        }
                    });
            },
            complete: function(){
        
        	}
        });
    }
    getD()
});
</script>