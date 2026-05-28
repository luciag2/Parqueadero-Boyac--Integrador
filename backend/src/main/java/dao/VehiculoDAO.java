package dao;

import model.Vehiculo;
import util.ConexionDB;

import java.sql.*;
import java.util.ArrayList;
import java.util.List;

/**
 * Patrón DAO: encapsula todo el acceso a la tabla 'vehiculos'.
 * El Servlet nunca toca SQL directamente — usa este DAO.
 * Principio: Separación de Responsabilidades (Single Responsibility).
 */
public class VehiculoDAO {

    // ── Insertar ───────────────────────────────────────
    public Vehiculo insertar(Vehiculo v) throws SQLException {
        String sql = "INSERT INTO vehiculos (placa, tipo, propietario, telefono) VALUES (?, ?, ?, ?)";
        try (Connection cn = ConexionDB.getConexion();
             PreparedStatement ps = cn.prepareStatement(sql, Statement.RETURN_GENERATED_KEYS)) {

            ps.setString(1, v.getPlaca().toUpperCase());
            ps.setString(2, v.getTipo().toUpperCase());
            ps.setString(3, v.getPropietario());
            ps.setString(4, v.getTelefono());
            ps.executeUpdate();

            try (ResultSet rs = ps.getGeneratedKeys()) {
                if (rs.next()) v.setId(rs.getInt(1));
            }
        }
        return v;
    }

    // ── Listar todos ───────────────────────────────────
    public List<Vehiculo> listarTodos() throws SQLException {
        List<Vehiculo> lista = new ArrayList<>();
        String sql = "SELECT id, placa, tipo, propietario, telefono FROM vehiculos ORDER BY id";
        try (Connection cn = ConexionDB.getConexion();
             PreparedStatement ps = cn.prepareStatement(sql);
             ResultSet rs = ps.executeQuery()) {

            while (rs.next()) lista.add(mapear(rs));
        }
        return lista;
    }

    // ── Buscar por ID ──────────────────────────────────
    public Vehiculo buscarPorId(int id) throws SQLException {
        String sql = "SELECT id, placa, tipo, propietario, telefono FROM vehiculos WHERE id = ?";
        try (Connection cn = ConexionDB.getConexion();
             PreparedStatement ps = cn.prepareStatement(sql)) {

            ps.setInt(1, id);
            try (ResultSet rs = ps.executeQuery()) {
                return rs.next() ? mapear(rs) : null;
            }
        }
    }

    // ── Buscar por placa ───────────────────────────────
    public Vehiculo buscarPorPlaca(String placa) throws SQLException {
        String sql = "SELECT id, placa, tipo, propietario, telefono FROM vehiculos WHERE placa = ?";
        try (Connection cn = ConexionDB.getConexion();
             PreparedStatement ps = cn.prepareStatement(sql)) {

            ps.setString(1, placa.toUpperCase());
            try (ResultSet rs = ps.executeQuery()) {
                return rs.next() ? mapear(rs) : null;
            }
        }
    }

    // ── Actualizar ─────────────────────────────────────
    public boolean actualizar(Vehiculo v) throws SQLException {
        String sql = "UPDATE vehiculos SET tipo=?, propietario=?, telefono=? WHERE id=?";
        try (Connection cn = ConexionDB.getConexion();
             PreparedStatement ps = cn.prepareStatement(sql)) {

            ps.setString(1, v.getTipo().toUpperCase());
            ps.setString(2, v.getPropietario());
            ps.setString(3, v.getTelefono());
            ps.setInt   (4, v.getId());
            return ps.executeUpdate() > 0;
        }
    }

    // ── Eliminar ───────────────────────────────────────
    public boolean eliminar(int id) throws SQLException {
        String sql = "DELETE FROM vehiculos WHERE id = ?";
        try (Connection cn = ConexionDB.getConexion();
             PreparedStatement ps = cn.prepareStatement(sql)) {

            ps.setInt(1, id);
            return ps.executeUpdate() > 0;
        }
    }

    // ── Mapper ─────────────────────────────────────────
    private Vehiculo mapear(ResultSet rs) throws SQLException {
        return new Vehiculo(
            rs.getInt   ("id"),
            rs.getString("placa"),
            rs.getString("tipo"),
            rs.getString("propietario"),
            rs.getString("telefono")
        );
    }
}
