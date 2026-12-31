<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Localização" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Redirecionando com localização | Portal FFA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <style>
    html,
    body {
      background-color: #f4f6f9;
      min-height: 100vh;
      overflow-x: hidden;
    }

    .geo-card {
      border: none;
      border-radius: 12px;
      box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08);
      background-color: #ffffff;
      overflow: hidden;
    }

    .geo-header {
      background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
      color: #ffffff;
      padding: 1.35rem 1.25rem;
      text-align: center;
    }

    .mobile-touch-btn {
      min-height: 44px;
      font-weight: 600;
      font-size: 0.92rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.45rem;
    }
  </style>
</head>

<body class="d-flex flex-column min-vh-100">
  <main class="flex-grow-1 d-flex align-items-center py-4">
    <div class="container px-3 px-sm-4">
      <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
          <div class="card geo-card">
            <div class="geo-header">
              <i class="fas fa-map-marker-alt fa-2x mb-2"></i>
              <h1 class="h5 mb-0 fw-bold">Localização</h1>
              <div class="small text-light opacity-75">Portal Frotas &middot; FFA</div>
            </div>

            <div class="card-body p-4 text-center">
              <div id="statusCarregando">
                <div class="spinner-border text-primary mb-3" role="status" aria-hidden="true"></div>
                <h2 class="h6 fw-bold text-dark mb-1">Obtendo sua localização...</h2>
                <p class="small text-muted mb-0">
                  Permita o acesso ao GPS/localização do navegador para continuar.
                </p>
              </div>

              <div id="statusErro" class="d-none">
                <div class="alert alert-danger small text-start mb-3" role="alert" id="mensagemErro"></div>
                <button type="button" class="btn btn-primary mobile-touch-btn w-100 mb-2" onclick="window.location.reload()">
                  <i class="fas fa-redo"></i>
                  <span>Tentar novamente</span>
                </button>
                <a href="https://ffa.frotas.painel-telecom.com/toaqui.php" class="btn btn-outline-secondary mobile-touch-btn w-100">
                  <i class="fas fa-arrow-right"></i>
                  <span>Continuar sem localização</span>
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <footer class="py-3 bg-white border-top mt-auto">
    <div class="container px-3 px-md-4">
      <div class="small text-muted">Copyright &copy; FFA Infraestrutura <?= date('Y') ?></div>
    </div>
  </footer>

  <script>
    (function () {
      const boxCarregando = document.getElementById('statusCarregando');
      const boxErro = document.getElementById('statusErro');
      const msgErro = document.getElementById('mensagemErro');

      function mostrarErro(texto) {
        if (boxCarregando) boxCarregando.classList.add('d-none');
        if (msgErro) msgErro.textContent = texto;
        if (boxErro) boxErro.classList.remove('d-none');
      }

      if (!navigator.geolocation) {
        mostrarErro('Geolocalização não é suportada pelo seu navegador.');
        return;
      }

      navigator.geolocation.getCurrentPosition(
        function (position) {
          const lat = position.coords.latitude;
          const lon = position.coords.longitude;
          const url = `https://ffa.frotas.painel-telecom.com/toaqui.php?latitude=${encodeURIComponent(lat)}&longitude=${encodeURIComponent(lon)}`;
          window.location.href = url;
        },
        function (error) {
          mostrarErro('Erro ao obter localização: ' + error.message);
        },
        {
          enableHighAccuracy: true,
          timeout: 15000,
          maximumAge: 0
        }
      );
    })();
  </script>
</body>

</html>