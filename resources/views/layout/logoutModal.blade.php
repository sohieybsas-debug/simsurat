<div class="modal fade" id="logoutModal" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

            <form action="{{ route('logout') }}" method="POST">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi LogOut</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <p>Yakin ingin Logout?</p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">LogOut</button>
                </div>

            </form>

        </div>
    </div>
</div>