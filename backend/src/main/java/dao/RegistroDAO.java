package dao;

import model.Registro;
import model.Vehiculo;
import util.ConexionDB;

import java.sql.*;
import java.util.ArrayList;
import java.util.List;

/**
 * Patrón DAO para la tabla 'registros'.
 * Incluye: registrarEntrada, registrarSalida (con cálculo de tarifa),
 * listarActivos, listarHistorial, verificarVehiculoAdentro, reporteDiario.
 */
public class RegistroDAO {

    /** Tarifas por hora en COP */
    private static final int TARIFA_CARRO  = 3000;
    private static final int TARIFA_MOTO   = 1500;
    private static final int TARIFA_CAMION = 5000;

    // ── Verificar si un vehículo ya tiene registro ACTIVO ──────────────
    /**
     * Opción 3: Detecta duplicados de entrada.
     * @return id del registro activo, o -1 si no está adentro.
     */
    public int verificarVehiculoAdentro(int vehiculoId) throws SQLException {
        String sql = "SELECT id FROM registros WHERE vehiculo_id = ? AND estado = 'ACTIVO' LIMIT 1";
        try (Connection cn = ConexionDB.getConexion();
             PreparedStatement ps = cn.prepareStatement(sql)) {

            ps.setInt(1, vehiculoId);
            try (ResultSet rs = ps.executeQuery()) {
                return rs.next() ? rs.getInt("id") : -1;
            }
        }
    }

    // ── Registrar entrada ──────────────────────────────────────────────
    public Registro registrarEntrada(int vehiculoId) throws SQLException {
        String sql = "INSERT INTO registros (vehiculo_id, entrada, estado) VALUES (?, NOW(), 'ACTIVO')";
        try (Connection cn = ConexionDB.getConexion();
             PreparedStatement ps = cn.prepareStatement(sql, Statement.RETURN_GENERATED_KEYS)) {

            ps.setInt(1, vehiculoId);
            ps.executeUpdate();

            int nuevoId = -1;
            try (ResultSet rs = ps.getGeneratedKeys()) {
                if (rs.next()) nuevoId = rs.getInt(1);
            }
            return buscarPorId(nuevoId);
        }
    }

    // ── Registrar salida y calcular tarifa ─────────────────────────────
    /**
     * Paso 1: Obtener la hora de entrada del registro.
     * Paso 2: Calcular minutos transcurridos.
     * Paso 3: Calcular horas usando ceil(minutos/60), mínimo 1 hora con Math.max(1,...).
     * Paso 4: Multiplicar horas × tarifa del tipo de vehículo.
     * Paso 5: UPDATE (no INSERT) porque el registro ya existe desde la entrada.
     */
    public Registro registrarSalida(int registroId) throws SQLException {
        // 1. Leer datos actuales del registro
        Registro reg = buscarPorId(registroId);
        if (reg == null) return null;

        // 2. Calcular tarifa
        String tipo    = reg.getVehiculo().getTipo().toUpperCase();
        int    tarHora = getTarifaPorTipo(tipo);

        String sqlTiempo = "SELECT TIMESTAMPDIFF(MINUTE, entrada, NOW()) AS minutos FROM registros WHERE id = ?";
        long   minutos   = 0;
        try (Connection cn = ConexionDB.getConexion();
             PreparedStatement ps = cn.prepareStatement(sqlTiempo)) {

            ps.setInt(1, registroId);
            try (ResultSet rs = ps.executeQuery()) {
                if (rs.next()) minutos = rs.getLong("minutos");
            }
        }

        // 3. Horas: mínimo 1, redondeando hacia arriba
        long   horas   = Math.max(1, (long) Math.ceil(minutos / 60.0));
        double tarifa  = horas * tarHora;

        // 4. UPDATE: registrar salida y tarifa calculada
        String sqlUpdate = "UPDATE registros SET salida=NOW(), tarifa=?, estado='FINALIZADO' WHERE id=?";
        try (Connection cn = ConexionDB.getConexion();
             PreparedStatement ps = cn.prepareStatement(sqlUpdate)) {

            ps.setDouble(1, tarifa);
            ps.setInt   (2, registroId);
            ps.executeUpdate();
        }

        // 5. Retornar registro actualizado
        return buscarPorId(registroId);
    }

    // ── Listar registros activos (vehículos adentro) ───────────────────
    public List<Registro> listarActivos() throws SQLException {
        return listarPorEstado("ACTIVO", null, null, null);
    }

    // ── Listar historial con filtros opcionales (Opción 2) ─────────────
    public List<Registro> listarHistorial(String desde, String hasta, String tipo) throws SQLException {
        return listarPorEstado("FINALIZADO", desde, hasta, tipo);
    }

    // ── Listar por estado con filtros dinámicos ────────────────────────
    private List<Registro> listarPorEstado(String estado, String desde, String hasta, String tipo)
            throws SQLException {

        StringBuilder sql = new StringBuilder(
            "SELECT r.id, r.entrada, r.salida, r.tarifa, r.estado, " +
            "       v.id AS v_id, v.placa, v.tipo AS v_tipo, v.propietario, v.telefono " +
            "FROM registros r INNER JOIN vehiculos v ON r.vehiculo_id = v.id " +
            "WHERE r.estado = ? "
        );

        List<Object> params = new ArrayList<>();
        params.add(estado);

        if (desde != null && !desde.isEmpty()) {
            sql.append("AND DATE(r.salida) >= ? ");
            params.add(desde);
        }
        if (hasta != null && !hasta.isEmpty()) {
            sql.append("AND DATE(r.salida) <= ? ");
            params.add(hasta);
        }
        if (tipo != null && !tipo.isEmpty()) {
            sql.append("AND v.tipo = ? ");
            params.add(tipo.toUpperCase());
        }

        sql.append("ORDER BY r.id DESC");

        List<Registro> lista = new ArrayList<>();
        try (Connection cn = ConexionDB.getConexion();
             PreparedStatement ps = cn.prepareStatement(sql.toString())) {

            for (int i = 0; i < params.size(); i++) {
                ps.setObject(i + 1, params.get(i));
            }

            try (ResultSet rs = ps.executeQuery()) {
                while (rs.next()) lista.add(mapear(rs));
            }
        }
        return lista;
    }

    // ── Buscar por ID ──────────────────────────────────────────────────
    public Registro buscarPorId(int id) throws SQLException {
        String sql = "SELECT r.id, r.entrada, r.salida, r.tarifa, r.estado, " +
                     "       v.id AS v_id, v.placa, v.tipo AS v_tipo, v.propietario, v.telefono " +
                     "FROM registros r INNER JOIN vehiculos v ON r.vehiculo_id = v.id " +
                     "WHERE r.id = ?";
        try (Connection cn = ConexionDB.getConexion();
             PreparedStatement ps = cn.prepareStatement(sql)) {

            ps.setInt(1, id);
            try (ResultSet rs = ps.executeQuery()) {
                return rs.next() ? mapear(rs) : null;
            }
        }
    }

    // ── Reporte diario (Opción 1) ──────────────────────────────────────
    /**
     * Retorna total de ingresos y cantidad de salidas del día actual.
     * JSON: {"totalDia":45000.0, "cantidadSalidas":8, "fecha":"2026-05-09"}
     */
    public String reporteDiario() throws SQLException {
        String sql = "SELECT COALESCE(SUM(tarifa),0) AS total, COUNT(*) AS cantidad, " +
                     "       CURDATE() AS fecha " +
                     "FROM registros WHERE DATE(salida) = CURDATE() AND estado = 'FINALIZADO'";

        try (Connection cn = ConexionDB.getConexion();
             PreparedStatement ps = cn.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {

            if (rs.next()) {
                double total    = rs.getDouble("total");
                int    cantidad = rs.getInt   ("cantidad");
                String fecha    = rs.getString("fecha");
                return String.format("{\"totalDia\":%.2f,\"cantidadSalidas\":%d,\"fecha\":\"%s\"}",
                        total, cantidad, fecha);
            }
        }
        return "{\"totalDia\":0,\"cantidadSalidas\":0,\"fecha\":\"" + java.time.LocalDate.now() + "\"}";
    }

    // ── Tarifa por tipo ────────────────────────────────────────────────
    private int getTarifaPorTipo(String tipo) {
        switch (tipo) {
            case "MOTO":   return TARIFA_MOTO;
            case "CAMION": return TARIFA_CAMION;
            default:       return TARIFA_CARRO;
        }
    }

    // ── Mapper ─────────────────────────────────────────────────────────
    private Registro mapear(ResultSet rs) throws SQLException {
        Vehiculo v = new Vehiculo(
            rs.getInt   ("v_id"),
            rs.getString("placa"),
            rs.getString("v_tipo"),
            rs.getString("propietario"),
            rs.getString("telefono")
        );

        Registro r = new Registro();
        r.setId      (rs.getInt   ("id"));
        r.setVehiculo(v);
        r.setEntrada (rs.getString("entrada") != null ? rs.getString("entrada").toString() : null);
        r.setSalida  (rs.getString("salida")  != null ? rs.getString("salida").toString()  : null);
        r.setTarifa  (rs.getDouble("tarifa"));
        r.setEstado  (rs.getString("estado"));
        return r;
    }
}
