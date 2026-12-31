<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Portal Frotas" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Portal Frotas | FFA</title>
  <link href="src/css/styles.css" rel="stylesheet" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <style>
    html,
    body {
      background-color: #f4f6f9;
      overflow-x: hidden;
      min-height: 100vh;
    }

    .login-header-banner {
      background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
      color: #ffffff;
      border-top-left-radius: 12px;
      border-top-right-radius: 12px;
      padding: 1.5rem 1.25rem;
      text-align: center;
    }

    .login-logo {
      width: 96px;
      height: 96px;
      object-fit: contain;
      border-radius: 50%;
      background-color: #ffffff;
      padding: 6px;
      box-shadow: 0 4px 12px rgba(15, 23, 42, 0.25);
    }

    .login-card {
      border: none;
      border-radius: 12px;
      box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08);
      background-color: #ffffff;
      overflow: hidden;
    }

    .form-floating > .form-control {
      min-height: 52px;
      border-radius: 8px;
    }

    .login-btn {
      min-height: 44px;
      font-weight: 600;
      font-size: 0.92rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.45rem;
    }

    .btn-portais-ffa {
      background-color: #003d99;
      border-color: #003d99;
      color: #ffffff;
    }

    .btn-portais-ffa:hover,
    .btn-portais-ffa:focus {
      background-color: #002b6b;
      border-color: #002b6b;
      color: #ffffff;
    }

    .password-toggle-btn {
      position: absolute;
      top: 50%;
      right: 0.65rem;
      transform: translateY(-50%);
      border: 0;
      background: transparent;
      color: #64748b;
      padding: 0.35rem 0.5rem;
      z-index: 5;
    }

    .password-toggle-btn:hover {
      color: #1e293b;
    }
  </style>
</head>

<body class="d-flex flex-column min-vh-100">
  <div id="layoutAuthentication" class="d-flex flex-column flex-grow-1">
    <div id="layoutAuthentication_content" class="flex-grow-1 d-flex align-items-center py-4">
      <main class="w-100">
        <div class="container px-3 px-sm-4">
          <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
              <div class="card login-card">
                <div class="login-header-banner">
                  <img src="src/images/logoredonda.png" alt="Logo FFA Frotas" class="login-logo mb-2" />
                  <h1 class="h5 mb-0 fw-bold">Portal Frotas</h1>
                  <div class="small text-light opacity-75">FFA Infraestrutura</div>
                </div>

                <div class="card-body p-3 p-sm-4">
                  <form method="post" action="./control/logincontrole.php">
                    <div class="form-floating mb-3">
                      <input class="form-control" name="login" id="inputEmail" type="text" placeholder="Usuário" autocomplete="username" required />
                      <label for="inputEmail">Usuário</label>
                    </div>

                    <div class="form-floating mb-3 position-relative">
                      <input class="form-control pe-5" name="pass" id="inputPassword" type="password" placeholder="Senha" autocomplete="current-password" />
                      <label for="inputPassword">Senha</label>
                      <button type="button" class="password-toggle-btn" id="togglePasswordBtn" aria-label="Mostrar ou ocultar senha">
                        <i class="fas fa-eye" id="togglePasswordIcon"></i>
                      </button>
                    </div>

                    <div class="d-grid mt-3">
                      <button type="submit" class="btn btn-primary login-btn">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>Entrar</span>
                      </button>
                    </div>
                  </form>

                  <div class="d-grid gap-2 mt-3 pt-3 border-top">
                    <a href="./recsenha.php" class="btn btn-outline-secondary login-btn">
                      <i class="fas fa-key"></i>
                      <span>Recuperar Senha</span>
                    </a>
                    <a href="https://painel-telecom.com/" class="btn btn-portais-ffa login-btn">
                      <i class="fas fa-th"></i>
                      <span>Portais FFA</span>
                    </a>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </main>
    </div>

    <div id="layoutAuthentication_footer">
      <footer class="py-4 bg-white border-top mt-auto">
        <div class="container-fluid px-3 px-md-4">
          <div class="d-flex align-items-center justify-content-between small">
            <div class="text-muted">Copyright &copy; FFA Infraestrutura</div>
          </div>
        </div>
      </footer>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>
  <script>
    (function () {
      const btn = document.getElementById('togglePasswordBtn');
      const input = document.getElementById('inputPassword');
      const icon = document.getElementById('togglePasswordIcon');
      if (!btn || !input || !icon) return;

      btn.addEventListener('click', function () {
        const isPassword = input.getAttribute('type') === 'password';
        input.setAttribute('type', isPassword ? 'text' : 'password');
        icon.classList.toggle('fa-eye', !isPassword);
        icon.classList.toggle('fa-eye-slash', isPassword);
      });
    })();
  </script>
</body>

</html>