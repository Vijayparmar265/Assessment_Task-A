<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title>Dashboard</title>

    <!-- Custom fonts for this template-->
    <link href="{{ asset('assets/vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet" type="text/css">
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet">

    <!-- Custom styles for this template-->
    <link href="{{ asset('assets/css/sb-admin-2.min.css') }}" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link href="{{ asset('css/modern-overrides.css') }}" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js" ></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" ></script>
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <style>
        /* Keep sidebar fixed while content scrolls */
        #accordionSidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            overflow-y: auto;
            width: 14rem;
        }

        #content-wrapper {
            margin-left: 14rem;
        }

        @media (max-width: 992px) {
            #accordionSidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            #content-wrapper {
                margin-left: 0;
            }
        }
    </style>
</head>

<body id="page-top">

    <!-- Page Wrapper -->
    <div id="wrapper">

        <!-- Sidebar -->
        <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

            <!-- Sidebar - Brand -->
            <a class="sidebar-brand d-flex align-items-center justify-content-center" href="">
                <div class="sidebar-brand-icon rotate-n-15">
                    <i class="fas fa-laugh-wink"></i>
                </div>
                <!-- <div class="sidebar-brand-text mx-3">SB Admin <sup>2</sup></div> -->
            </a>

            <!-- Divider -->
            <hr class="sidebar-divider my-0">

            <!-- Nav Item - Dashboard -->
            <!-- <li class="nav-item active">
                <a class="nav-link" href="index.html">
                    <i class="fas fa-fw fa-tachometer-alt"></i>
                    <span>Dashboard</span></a>
            </li> -->
            <!-- Divider -->
            <hr class="sidebar-divider my-0">

            <!-- Nav Item - Contacts -->
            <li class="nav-item">
                <a class="nav-link" href="{{ route('contacts.index') }}">
                    <i class="fas fa-fw fa-address-book"></i>
                    <span>Contacts</span></a>
            </li>

            <!-- Nav Item - Custom Fields -->
            <li class="nav-item">
                <a class="nav-link" href="{{ route('custom-fields.index') }}">
                    <i class="fas fa-fw fa-cogs"></i>
                    <span>Custom Fields</span></a>
            </li>

            <!-- Divider -->
            <hr class="sidebar-divider">
        </ul>
        <!-- End of Sidebar -->

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
                    <ul class="navbar-nav ml-auto">

                        <!-- Nav Item - User Information -->
                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="mr-2 d-none d-lg-inline text-gray-600 small">{{ Auth::check() ? Auth::user()->name : 'Admin' }}</span>
                                <img class="img-profile rounded-circle"
                                    src="{{ asset('assets/img/undraw_profile.svg') }}">
                            </a>
                            <!-- Dropdown - User Information -->
                            <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in"
                                aria-labelledby="userDropdown">
                                <!-- <a class="dropdown-item" href="#">
                                    <i class="fas fa-user fa-sm fa-fw mr-2 text-gray-400"></i>
                                    Profile
                                </a> -->
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="#" data-toggle="modal" data-target="#logoutModal">
                                    <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                                    Logout
                                </a>
                            </div>
                        </li>

                    </ul>

                </nav>
                <!-- End of Topbar -->

                <!-- Begin Page Content -->
                <div class="container-fluid">
                    <div id="ajax-alert" class="alert d-none mt-3" role="alert"></div>
                    @yield('content')
                </div>
                <!-- /.container-fluid -->

            </div>
            <!-- End of Main Content -->

            <!-- Footer -->
            <footer class="sticky-footer bg-white">
                <div class="container my-auto">
                    <div class="copyright text-center my-auto">
                        <span>Copyright &copy; Your Website 2025</span>
                    </div>
                </div>
            </footer>
            <!-- End of Footer -->

        </div>
        <!-- End of Content Wrapper -->

    </div>
    <!-- End of Page Wrapper -->

    <!-- Scroll to Top Button-->
    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>

    <!-- Delete Confirmation Modal-->
    <div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Contact</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p id="deleteConfirmMessage" class="mb-0">Are you sure you want to delete this contact?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteButton" data-loading-text="Deleting...">
                        Delete
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Logout Modal-->
    <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Ready to Leave?</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">Are you sure you want to logout?</div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                    <a class="btn btn-primary" href="{{ route('logout') }}">Logout</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap core JavaScript-->
    <script src="{{ asset('assets/vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>

    <!-- Core plugin JavaScript-->
    <script src="{{ asset('assets/vendor/jquery-easing/jquery.easing.min.js') }}"></script>

    <!-- Custom scripts for all pages-->
    <script src="{{ asset('assets/js/sb-admin-2.min.js') }}"></script>

    <!-- Page level plugins -->
    <script src="{{ asset('assets/vendor/chart.js/Chart.min.js') }}"></script>

    <!-- Page level custom scripts -->
    <script src="{{ asset('assets/js/demo/chart-area-demo.js') }}"></script>
    <script src="{{ asset('assets/js/demo/chart-pie-demo.js') }}"></script>

    <script>
        (() => {
            const alertBox = document.getElementById('ajax-alert');
            const getCsrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            const showAlert = (message, type = 'success') => {
                if (!alertBox || !message) {
                    return;
                }

                alertBox.textContent = message;
                alertBox.className = `alert alert-${type} mt-3`;
                alertBox.classList.remove('d-none');

                if (alertBox.dataset.timeoutId) {
                    clearTimeout(Number(alertBox.dataset.timeoutId));
                }
                const timeoutId = setTimeout(() => {
                    alertBox.classList.add('d-none');
                }, 5000);
                alertBox.dataset.timeoutId = String(timeoutId);
            };

            const resetFieldErrors = (form) => {
                if (!form) {
                    return;
                }
                form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
                form.querySelectorAll('.js-ajax-error').forEach((el) => el.remove());
            };

            const applyFieldErrors = (form, errors = {}) => {
                if (!form) {
                    return;
                }
                Object.entries(errors).forEach(([field, messages]) => {
                    const input = form.querySelector(`[name="${field}"]`);
                    if (!input) {
                        return;
                    }
                    input.classList.add('is-invalid');
                    const feedback = document.createElement('div');
                    feedback.className = 'invalid-feedback d-block js-ajax-error';
                    feedback.textContent = messages?.[0] || 'Invalid value.';
                    const container = input.closest('.form-group') || input.parentElement;
                    container?.appendChild(feedback);
                });
            };

            const toggleButtonState = (button, isLoading) => {
                if (!button) {
                    return;
                }
                if (isLoading) {
                    if (!button.dataset.originalHtml) {
                        button.dataset.originalHtml = button.innerHTML;
                    }
                    button.disabled = true;
                    const loadingText = button.dataset.loadingText || 'Processing...';
                    button.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> ${loadingText}`;
                } else {
                    button.disabled = false;
                    if (button.dataset.originalHtml) {
                        button.innerHTML = button.dataset.originalHtml;
                    }
                }
            };

            const closeModal = (selector) => {
                if (!selector) {
                    return;
                }
                const modalEl = document.querySelector(selector);
                if (!modalEl || !window.bootstrap?.Modal) {
                    return;
                }
                const instance = window.bootstrap.Modal.getInstance(modalEl) || new window.bootstrap.Modal(modalEl);
                instance?.hide();
            };

            const handleAjaxFormSubmit = (event) => {
                const form = event.target;
                const isAjaxForm = form instanceof HTMLFormElement && (
                    form.classList.contains('ajax-contact-form') ||
                    form.classList.contains('js-ajax-form') ||
                    form.dataset.ajaxForm === 'true'
                );
                if (!isAjaxForm) {
                    return;
                }
                event.preventDefault();

                const submitButton = form.querySelector('button[type="submit"]');
                toggleButtonState(submitButton, true);
                resetFieldErrors(form);

                const formData = new FormData(form);

                fetch(form.action, {
                    method: form.getAttribute('method') || 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': getCsrf()
                    },
                    body: formData
                })
                    .then(async (response) => {
                        const data = await response.json().catch(() => ({}));
                        if (!response.ok) {
                            const message = data.message || 'Something went wrong.';
                            if (response.status === 422) {
                                applyFieldErrors(form, data.errors || {});
                            }
                            showAlert(message, 'danger');
                            throw new Error(message);
                        }

                        showAlert(
                            form.dataset.successMessage || data.message || 'Operation completed.'
                        );

                        if (form.dataset.resetOnSuccess === 'true') {
                            form.reset();
                        }

                        if (form.dataset.closeModalId) {
                            closeModal(form.dataset.closeModalId);
                        }

                        const redirectUrl = form.dataset.redirectSuccess;
                        if (redirectUrl) {
                            setTimeout(() => {
                                window.location.href = redirectUrl;
                            }, 1500);
                        }

                        document.dispatchEvent(new CustomEvent('ajax-form:success', {
                            detail: {
                                form,
                                data
                            }
                        }));
                    })
                    .catch((error) => {
                        console.error(error);
                    })
                    .finally(() => {
                        toggleButtonState(submitButton, false);
                    });
            };

            const deleteConfirmModalEl = document.getElementById('deleteConfirmModal');
            const deleteConfirmMessage = document.getElementById('deleteConfirmMessage');
            const deleteConfirmButton = document.getElementById('confirmDeleteButton');
            const DeleteModalClass = window.bootstrap?.Modal || null;
            const deleteModal = deleteConfirmModalEl && DeleteModalClass
                ? new DeleteModalClass(deleteConfirmModalEl)
                : null;
            let pendingDeleteForm = null;

            const performDelete = (form) => {
                if (!form) {
                    return;
                }

                const submitButton = form.querySelector('button[type="submit"]');
                toggleButtonState(submitButton, true);
                toggleButtonState(deleteConfirmButton, true);

                const formData = new FormData(form);

                fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': getCsrf()
                    },
                    body: formData
                })
                    .then(async (response) => {
                        const data = await response.json().catch(() => ({}));
                        if (!response.ok) {
                            const message = data.message || 'Unable to delete the contact.';
                            showAlert(message, 'danger');
                            throw new Error(message);
                        }

                        showAlert(
                            form.dataset.successMessage || data.message || 'Contact deleted.'
                        );

                        const row = form.closest('tr');
                        if (row) {
                            const parentBody = row.parentElement;
                            row.remove();
                            document.dispatchEvent(new CustomEvent('ajax-delete:success', {
                                detail: {
                                    form,
                                    tableBody: parentBody
                                }
                            }));
                        }
                    })
                    .catch((error) => {
                        console.error(error);
                    })
                    .finally(() => {
                        toggleButtonState(submitButton, false);
                        toggleButtonState(deleteConfirmButton, false);
                        deleteModal?.hide();
                    });
            };

            const handleDeleteFormSubmit = (event) => {
                const form = event.target;
                if (!(form instanceof HTMLFormElement) || !form.classList.contains('ajax-delete-form')) {
                    return;
                }

                event.preventDefault();
                const targetName = form.dataset.contactName || 'this contact';

                if (!deleteModal) {
                    if (confirm(`Are you sure you want to delete ${targetName}?`)) {
                        performDelete(form);
                    }
                    return;
                }

                pendingDeleteForm = form;
                if (deleteConfirmMessage) {
                    deleteConfirmMessage.textContent = `Are you sure you want to delete ${targetName}?`;
                }
                deleteModal.show();
            };

            deleteConfirmButton?.addEventListener('click', () => {
                if (!pendingDeleteForm) {
                    deleteModal?.hide();
                    return;
                }
                const form = pendingDeleteForm;
                pendingDeleteForm = null;
                performDelete(form);
            });

            const handleModalDismissClick = (event) => {
                const trigger = event.target.closest('[data-bs-dismiss="modal"], [data-dismiss="modal"]');
                if (!trigger) {
                    return;
                }
                const modalElement = trigger.closest('.modal');
                if (!modalElement) {
                    return;
                }

                const ModalClass = window.bootstrap?.Modal;
                if (ModalClass) {
                    event.preventDefault();
                    const instance = ModalClass.getInstance(modalElement) || new ModalClass(modalElement);
                    instance.hide();
                    return;
                }

                if (window.jQuery && typeof window.jQuery(modalElement).modal === 'function') {
                    event.preventDefault();
                    window.jQuery(modalElement).modal('hide');
                }
            };

            document.addEventListener('submit', handleAjaxFormSubmit);
            document.addEventListener('submit', handleDeleteFormSubmit);
            document.addEventListener('click', handleModalDismissClick);

            window.AppUi = {
                showAlert
            };
        })();
    </script>

    @stack('scripts')
    
</body>

</html>