# Flotify - Gestión de Transporte y Flota Operativa

<p align="center">
  <img src="public/images/logo_sinfondo.png" alt="Flotify Logo" width="180">
  <br>
  <strong>Plataforma Integral de Control Operativo, Liquidaciones de Viajes y Monitoreo de Combustible</strong>
  <br>
  <sub>Optimizada para empresas de transporte de carga pesada, cisternas y logística agroindustrial.</sub>
</p>

---

## 🌟 Características Principales

### 📱 Experiencia Conductor (PWA Mobile)

- **Instalación como App Nativa (PWA):** Instalable en dispositivos Android e iOS (Safari / Chrome) con un solo toque.
- **Registro Ágil de Viajes en Ruta:** Carga de fotografías de balanza y tickets de pesaje en tiempo real.
- **Registro de Abastecimiento de Petróleo:** Control inmediato de kilometraje, galones y comprobantes de combustible.

### 🏢 Gestión Administrativa y Gerencial (Filament 3)

- **Tarificación y Liquidaciones Automáticas:**
    - Cálculo dinámico de fletes por tonelada y por tramo (Base Cartavio, campos y destinos).
    - Compensación escalonada a conductores por viajes y tonelaje transportado.
    - Reglas financieras con retenciones, detracciones (Banco de la Nación) y pago líquido final.
    - Cierre y bloqueo de liquidaciones para auditoría contable.
- **Control de Flota y Cisternas:**
    - Gestión de tractos y cisternas (capacidad en galones/toneladas, estados operativos).
    - Asignación de vehículos a conductores.
- **Métricas e Inteligencia Operativa:**
    - Prorrateo dinámico de consumo de diésel.
    - Desglose semanal de gastos operativos, mantenimiento y gastos de maestranza.
    - Dashboards y gráficas de inversión con filtros dinámicos por rango de fechas y unidad.

### 🔐 Seguridad y Control de Acceso (RBAC Profesional)

- **Roles y Permisos Granulares:**
    - Control de accesos basado en roles (`sistemas`, `gerencia`, `conductor`).
    - Matriz visual de permisos configurables desde el panel (sin tocar código).
    - Conductor con interfaz exclusiva y protegida para operación móvil.
    - Gestión rápida de accesos ("Dar Acceso / Revocar Acceso") desde la lista de conductores.

---

## 🛠️ Stack Tecnológico

- **Backend:** [Laravel 10](https://laravel.com/) (PHP 8.2+)
- **Panel Administrativo:** [Filament v3](https://filamentphp.com/)
- **Base de Datos:** MySQL / MariaDB
- **Frontend / Assets:** Blade, TailwindCSS, Alpine.js, Livewire v3
- **Mobile / PWA:** Web App Manifest, Service Workers, Standalone Mode
- **Testing:** PHPUnit / Pest (Matriz de pruebas unitarias y funcionales al 100%)

---

## 🚀 Requisitos del Sistema

- PHP `>= 8.2` con extensiones: `pdo_mysql`, `mbstring`, `openssl`, `curl`, `gd` / `imagick`
- Composer `>= 2.0`
- MySQL `>= 8.0` o MariaDB `>= 10.4`
- Node.js & NPM (para compilación de assets si aplica)

---

## 👥 Perfiles y Niveles de Acceso 

| Perfil        | Tipo de Usuario          | Alcance en el Sistema                                                                                      |
| :------------ | :----------------------- | :--------------------------------------------------------------------------------------------------------- |
| **Sistemas**  | Superadministrador       | Auditoría integral, control de seguridad, parametrización de roles y permisos.                             |
| **Gerencia**  | Administración Operativa | Control de flota, validación y cierre de liquidaciones, precios de combustible y reportes de rentabilidad. |
| **Conductor** | Operador de Unidad       | Interfaz móvil simplificada (PWA) para registro de balanzas y control de combustible en ruta.              |

---

## 📄 Confidencialidad

Este software es de uso privado y exclusivo. Contiene lógica propietaria de liquidación de fletes y compensaciones operativas. Todos los derechos reservados.

## 👥 Integrante
- Acevedo Pichen Astrid Nayeli
- Cuenca Blas Maximo Jhunior
- Layza Ramirez Axl Mauricio
- Siccha Castro Eli Efrain
