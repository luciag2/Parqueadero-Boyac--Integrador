package servlet;

import dao.RegistroDAO;
import model.Registro;

import javax.servlet.annotation.WebServlet;
import javax.servlet.http.*;
import java.io.IOException;
import java.io.PrintWriter;
import java.util.List;

/**
 * API REST para /api/registros
 *
 * GET  /api/registros                          → listar activos
 * GET  /api/registros?estado=FINALIZADO        → historial
 * GET  /api/registros?estado=FINALIZADO&desde=&hasta=&tipo=  → historial filtrado (Opción 2)
 * GET  /api/registros/reporte                  → reporte diario (Opción 1)
 * POST /api/registros  {vehiculoId:3}          → registrar entrada (detecta duplicados - Opción 3)
 * PUT  /api/registros/{id}/salida              → registrar salida y calcular tarifa
 */
@WebServlet("/api/registros/*")
public class RegistroServlet extends HttpServlet {

    private final RegistroDAO dao = new RegistroDAO();

    // ── GET ────────────────────────────────────────────────────────────
    @Override
    protected void doGet(HttpServletRequest req, HttpServletResponse res) throws IOException {
        prepararRespuesta(res);
        PrintWriter out = res.getWriter();

        try {
            String pathInfo = req.getPathInfo(); // null, "/reporte", "/{id}/salida"
            String estado   = req.getParameter("estado");
            String desde    = req.getParameter("desde");
            String hasta    = req.getParameter("hasta");
            String tipo     = req.getParameter("tipo");

            // GET /api/registros/reporte  → reporte diario (Opción 1)
            if ("/reporte".equalsIgnoreCase(pathInfo)) {
                res.setStatus(200);
                out.print(dao.reporteDiario());
                return;
            }

            // GET /api/registros?estado=FINALIZADO[&desde=&hasta=&tipo=]
            if ("FINALIZADO".equalsIgnoreCase(estado)) {
                List<Registro> hist = dao.listarHistorial(desde, hasta, tipo);
                out.print(listaJson(hist));
                res.setStatus(200);
                return;
            }

            // GET /api/registros  → activos
            List<Registro> activos = dao.listarActivos();
            res.setStatus(200);
            out.print(listaJson(activos));

        } catch (Exception e) {
            res.setStatus(500);
            out.print("{\"error\":\"" + escapar(e.getMessage()) + "\"}");
        }
    }

    // ── POST ───────────────────────────────────────────────────────────
    @Override
    protected void doPost(HttpServletRequest req, HttpServletResponse res) throws IOException {
        prepararRespuesta(res);
        PrintWriter out = res.getWriter();

        try {
            String body       = leerBody(req);
            int    vehiculoId = extraerInt(body, "vehiculoId");

            if (vehiculoId <= 0) {
                res.setStatus(400);
                out.print("{\"error\":\"Campo obligatorio: vehiculoId (entero positivo)\"}");
                return;
            }

            // ── Opción 3: Detectar si el vehículo ya está adentro ─────
            int registroActivoId = dao.verificarVehiculoAdentro(vehiculoId);
            if (registroActivoId > 0) {
                res.setStatus(409);   // 409 Conflict
                out.print("{\"error\":\"El vehículo ya se encuentra en el parqueadero\","
                        + "\"registroActivo\":" + registroActivoId + "}");
                return;
            }

            // Registrar entrada
            Registro nuevo = dao.registrarEntrada(vehiculoId);
            if (nuevo != null) {
                res.setStatus(201);
                out.print(nuevo.toJson());
            } else {
                res.setStatus(404);
                out.print("{\"error\":\"Vehículo ID=" + vehiculoId + " no encontrado\"}");
            }

        } catch (Exception e) {
            res.setStatus(500);
            out.print("{\"error\":\"" + escapar(e.getMessage()) + "\"}");
        }
    }

    // ── PUT ────────────────────────────────────────────────────────────
    @Override
    protected void doPut(HttpServletRequest req, HttpServletResponse res) throws IOException {
        prepararRespuesta(res);
        PrintWriter out = res.getWriter();

        try {
            String pathInfo = req.getPathInfo(); // "/{id}/salida"

            if (pathInfo == null) {
                res.setStatus(400);
                out.print("{\"error\":\"Ruta inválida. Use PUT /api/registros/{id}/salida\"}");
                return;
            }

            // Parsear /{id}/salida
            String[] partes = pathInfo.split("/");
            // partes[0]="" partes[1]="{id}" partes[2]="salida"
            if (partes.length < 3 || !"salida".equalsIgnoreCase(partes[2])) {
                res.setStatus(400);
                out.print("{\"error\":\"Use PUT /api/registros/{id}/salida\"}");
                return;
            }

            int registroId = Integer.parseInt(partes[1]);
            Registro reg   = dao.registrarSalida(registroId);

            if (reg != null) {
                res.setStatus(200);
                out.print(reg.toJson());
            } else {
                res.setStatus(404);
                out.print("{\"error\":\"Registro ID=" + registroId + " no encontrado o ya finalizado\"}");
            }

        } catch (NumberFormatException e) {
            res.setStatus(400);
            out.print("{\"error\":\"ID de registro inválido\"}");
        } catch (Exception e) {
            res.setStatus(500);
            out.print("{\"error\":\"" + escapar(e.getMessage()) + "\"}");
        }
    }

    // ── Helpers ────────────────────────────────────────────────────────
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

    /** Serializa una lista de Registro a JSON array */
    private String listaJson(List<Registro> lista) {
        StringBuilder sb = new StringBuilder("[");
        for (int i = 0; i < lista.size(); i++) {
            if (i > 0) sb.append(",");
            sb.append(lista.get(i).toJson());
        }
        sb.append("]");
        return sb.toString();
    }

    /** Extrae un campo entero de un JSON simple */
    private int extraerInt(String json, String campo) {
        String patron = "\"" + campo + "\"";
        int pos = json.indexOf(patron);
        if (pos < 0) {
            // Intentar sin comillas (ej: {vehiculoId:3})
            patron = campo;
            pos = json.indexOf(patron);
            if (pos < 0) return -1;
        }
        pos += patron.length();
        // Avanzar hasta el primer dígito
        while (pos < json.length() && !Character.isDigit(json.charAt(pos))) pos++;
        if (pos >= json.length()) return -1;
        int fin = pos;
        while (fin < json.length() && Character.isDigit(json.charAt(fin))) fin++;
        try {
            return Integer.parseInt(json.substring(pos, fin));
        } catch (NumberFormatException e) {
            return -1;
        }
    }

    private String escapar(String s) {
        if (s == null) return "Error interno del servidor";
        return s.replace("\"", "'");
    }
}
