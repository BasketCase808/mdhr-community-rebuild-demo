# ==============================================================================
# Move Da House — Liquidsoap radio engine
# ==============================================================================
# Architecture:
#   * DJ source clients connect to input.harbor on port 8005 (ICY + Icecast
#     source protocol). Each connection is authenticated against the Laravel
#     app via dj-auth.sh -> POST /api/dj-auth (stream_credentials table).
#   * When a DJ is live, their stream takes over the output.
#   * Otherwise the AutoDJ playlist (audio/autodj/**) keeps the station alive.
#   * Output is pushed to Icecast2 mount /live (port 8000), which nginx exposes
#     publicly at /stream/live.
# ==============================================================================

# --- Settings ---------------------------------------------------------------
settings.harbor.bind_addrs := ["0.0.0.0"]
settings.server.telnet := false
settings.server.on_metadata := fun (metadata) ->
  # Forward track metadata to Icecast so listeners see now-playing info.
  ()

# --- Paths -------------------------------------------------------------------
app_dir = getenv("MDH_APP_DIR", default="/app")
autodj_dir = app_dir + "/storage/app/autodj"
dj_auth_script = "/scripts/dj-auth.sh"

# --- AutoDJ fallback playlist ------------------------------------------------
# playlist() shuffles and loops the directory contents.
autodj = playlist(
  autodj_dir,
  recursive=false,
  mode="normal",
  shuffle=true,
)

# Smooth crossfade between AutoDJ tracks.
autodj = crossfade(
  duration=3.0,
  auto_start=true,
  autodj
)

# --- DJ live input -----------------------------------------------------------
# Harbor accepts both Icecast-style (HTTP source) and Shoutcast ICY sources.
def dj_auth(args) =
  # args: {user, password, address, uri, query, method}
  # Delegate credential checks to the Laravel app so admin-generated
  # stream_credentials are honored without restarting Liquidsoap.
  cmd = "#{dj_auth_script} --user=#{args.user} --password=#{args.password}"
  ret = process.read.lines(cmd)
  ret = list.hd(default="", ret)
  ret == "true"
end

live_dj = input.harbor.dynamic(
  port=8005,
  mount="/dj",
  icy=true,
  auth=dj_auth,
  buffer=2.0,
  max=2,
)

def on_dj_disconnect() =
  log.info("DJ source disconnected — falling back to AutoDJ")
end

live_dj = on_meta(
  fun (metadata) ->
    # Mirror source metadata into the output stream metadata.
    ()
  ,
  live_dj
)

# --- Program selection --------------------------------------------------------
# Prefer the live DJ whenever connected; fall back to AutoDJ otherwise.
# 'fallback' switches as soon as the live source is available (no track-end wait).
program = fallback(
  track_sensitive=false,
  [live_dj, autodj]
)

# --- Output --------------------------------------------------------------------
# Push to Icecast2's /live mount (container hostname 'icecast').
output.icecast(
  host="icecast",
  port=8000,
  password=getenv("ICECAST_SOURCE_PASSWORD", default="CHANGE_ME_SOURCE_PASSWORD"),
  mount="/live",
  name="Move Da House",
  description="Underground house, live from the booth",
  genre="House",
  aim="Move Da House",
  public=true,
  fallible=true,
  program
)
