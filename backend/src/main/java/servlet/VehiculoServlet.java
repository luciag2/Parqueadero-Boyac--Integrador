package servlet;

import dao.VehiculoDAO;
import model.Vehiculo;

import javax.servlet.annotation.WebServlet;
import javax.servlet.http.*;
import java.io.IOException;
import java.io.PrintWriter;
import java.sql.SQLIntegrityConstraintViolationException;
import java.util.List;

/**
 * API REST para /api/vehiculos
 * GET    /api/vehiculos           → listar todos
 * GET    /api/vehiculos/{id}      → buscar por ID
 * GET    /api/vehiculos?placa=XX  → buscar por placa
 * POST   /api/vehiculos           → crear vehículo
 * PUT    /api/vehiculos/{id}      → actualizar vehículo
 * DELETE /api/vehiculos/{id}      → eliminar vehículo
 */
@WebServlet("/api/vehiculos/*")
public class VehiculoServlet extends HttpServlet {

    private final VehiculoDAO dao = new VehiculoDAO();

    // ── GET ────────────────────────────────────────────
    @Override
    protected void doGet(HttpServletRequest req, HttpServletResponse res) throws IOException {
        prepararRespuesta(res);
        PrintWriter out = res.getWriter();

        try {
            String pathInfo = req.getPathInfo();
            String placa    = req.getParameter("placa");

            // Buscar por placa: GET /api/vehiculos?placa=BOY001
            if (placa != null && !placa.isEmpty()) {
                Vehiculo v = dao.buscarPorPlaca(placa.toUpperCase());
                if (v != null) {
                    res.setStatus(200);
                    out.print(v.toJson());
                } else {
                    res.setStatus(404);
                    out.print("{\"error\":\"Vehículo con placa " + placa + " no encontrado\"}");
                }
                return;
            }

            // Buscar por ID: GET /api/vehiculos/3
            if (pathInfo != null && pathInfo.length() > 1) {
                int id = Integer.parseInt(pathInfo.substring(1));
                Vehiculo v = dao.buscarPorId(id);
                if (v != null) {
                    res.setStatus(200);
                    out.print(v.toJson());
                } else {
                    res.setStatus(404);
                    out.print("{\"error\":\"Vehículo ID=" + id + " no encontrado\"}");
                }
                return;
            }

            // Listar todos: GET /api/vehiculos
            List<Vehiculo> lista = dao.listarTodos();
            StringBuilder sb = new StringBuilder("[");
            for (int i = 0; i < lista.size(); i++) {
                if (i > 0) sb.append(",");
                sb.append(lista.get(i).toJson());
            }
            sb.append("]");
            res.setStatus(200);
            out.print(sb.toString());

        } catch (NumberFormatException e) {
            res.setStatus(400);
            out.print("{\"error\":\"ID inválido\"}");
        } catch (Exception e) {
            res.setStatus(500);
            out.print("{\"error\":\"" + escapar(e.getMessage()) + "\"}");
        }
    }

    // ── POST ───────────────────────────────────────────
    @Override
    protected void doPost(HttpServletRequest req, HttpServletResponse res) throws IOException {
        prepararRespuesta(res);
        PrintWriter out = res.getWriter();

        try {
            String body = leerBody(req);
            Vehiculo v  = parsearVehiculo(body);

            if (v.getPlaca() == null || v.getPlaca().isEmpty() ||
                v.getTipo() == null  || v.getTipo().isEmpty()  ||
                v.getPropietario() == null || v.getPropietario().isEmpty()) {
                res.setStatus(400);
                out.print("{\"error\":\"Campos obligatorios: placa, tipo, propietario\"}");
                return;
            }

            Vehiculo creado = dao.insertar(v);
            res.setStatus(201);
            out.print(creado.toJson());

        } catch (SQLIntegrityConstraintViolationException e) {
            res.setStatus(409);
            out.print("{\"error\":\"Ya existe un vehículo con esa placa\"}");
        } catch (Exception e) {
            res.setStatus(500);
            out.print("{\"error\":\"" + escapar(e.getMessage()) + "\"}");
        }
    }

    // ── PUT ────────────────────────────────────────────
    @Override
    protected void doPut(HttpServletRequest req, HttpServletResponse res) throws IOException {
        prepararRespuesta(res);
        PrintWriter out = res.getWriter();

        try {
            String pathInfo = req.getPathInfo();
            if (pathInfo == null || pathInfo.length() <= 1) {
                res.setStatus(400);
                out.print("{\"error\":\"Se requiere ID: PUT /api/vehiculos/{id}\"}");
                return;
            }

            int      id   = Integer.parseInt(pathInfo.substring(1));
            String   body = leerBody(req);
            Vehiculo v    = parsearVehiculo(body);
            v.setId(id);

            boolean ok = dao.actualizar(v);
            if (ok) {
                Vehiculo actualizado = dao.buscarPorId(id);
                res.setStatus(200);
                out.print(actualizado.toJson());
            } else {
                res.setStatus(404);
                out.print("{\"error\":\"Vehículo ID=" + id + " no encontrado\"}");
            }

        } catch (NumberFormatException e) {
            res.setStatus(400);
            out.print("{\"error\":\"ID inválido\"}");
        } catch (Exception e) {
            res.setStatus(500);
            out.print("{\"error\":\"" + escapar(e.getMessage()) + "\"}");
        }
    }

    // ── DELETE ─────────────────────────────────────────
    @Override
    protected void doDelete(HttpServletRequest req, HttpServletResponse res) throws IOException {
        prepararRespuesta(res);
        PrintWriter out = res.getWriter();

        try {
            String pathInfo = req.getPathInfo();
            if (pathInfo == null || pathInfo.length() <= 1) {
                res.setStatus(400);
                out.print("{\"error\":\"Se requiere ID: DELETE /api/vehiculos/{id}\"}");
                return;
            }

            int     id = Integer.parseInt(pathInfo.substring(1));
            boolean ok = dao.eliminar(id);

            if (ok) {
                res.setStatus(200);
                out.print("{\"mensaje\":\"Vehículo ID=" + id + " eliminado correctamente\"}");
            } else {
                res.setStatus(404);
                out.print("{\"error\":\"Vehículo ID=" + id + " no encontrado\"}");
            }

        } catch (SQLIntegrityConstraintViolationException e) {
            res.setStatus(409);
            out.print("{\"error\":\"No se puede eliminar: el vehículo tiene registros asociados\"}");
        } catch (NumberFormatException e) {
            res.setStatus(400);
            out.print("{\"error\":\"ID inválido\"}");
        } catch (Exception e) {
            res.setStatus(500);
            out.print("{\"error\":\"" + escapar(e.getMessage()) + "\"}");
        }
    }

    // ── Helpers ────────────────────────────────────────
    private void prepararRespuesta(HttpServletResponse res) {
        res.setContentType("application/json;charset=UTF-8");
    }

    private String leerBody(HttpServletRequest req) throws IOException {
        StringBuilder sb = new StringBuilder();
        try (java.io.BufferedReader br = req.getReader()) {
            String linea;
            while ((linea = br.readLine()) != null) sb.append(linea);
        }
        return sb.toString();
    }

    /** Parser JSON manual para Vehiculo (sin librerías externas) */
    private Vehiculo parsearVehiculo(String json) {
        Vehiculo v = new Vehiculo();
        v.setPlaca      (extraerCampo(json, "placa"));
        v.setTipo       (extraerCampo(json, "tipo"));
        v.setPropietario(extraerCampo(json, "propietario"));
        v.setTelefono   (extraerCampo(json, "telefono"));
        return v;
    }

    /** Extrae el valor de un campo string de un JSON simple */
    private String extraerCampo(String json, String campo) {
        String patron = "\"" + campo + "\"";
        int pos = json.indexOf(patron);
        if (pos < 0) return null;
        pos += patron.length();
        // Avanzar hasta la comilla abierta del valor
        int inicio = json.indexOf('"', pos) + 1;
        int fin    = json.indexOf('"', inicio);
        if (inicio <= 0 || fin < 0) return null;
        return json.substring(inicio, fin);
    }

    private String escapar(String s) {
        if (s == null) return "Error interno";
        return s.replace("\"", "'");
    }
}
