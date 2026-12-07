"""Builds assets/brand/machine-loader.svg (run: python3 scripts/tools/machine-loader.py <machine-black.png> <out.svg>;
needs pip install potracer numpy pillow): the logo's sewing machine, traced to vector, running.
The handwheel turns (spokes and hub), the needle bar goes up and down, and amber stitches run
out from the needle along the table. Animations are SMIL, so the SVG also animates as a CSS
background image. Source: assets/brand/machine-black.png (667x400)."""
import sys
import numpy as np
from PIL import Image
import potrace

SRC, OUT = sys.argv[1], sys.argv[2]
CREAM, AMBER, INK = "#F5F0E8", "#D4891A", "#0A0A0A"

a = np.array(Image.open(SRC))[:, :, 3] > 128
H, W = a.shape

# Parts that move are erased from the bitmap and redrawn as vectors below.
def ellipse_mask(cx, cy, rx, ry):
    yy, xx = np.ogrid[:H, :W]
    return ((xx - cx) / rx) ** 2 + ((yy - cy) / ry) ** 2 <= 1

a[ellipse_mask(552, 112, 23, 99) & (np.arange(W)[None, :] > 537)] = False  # the handwheel (redrawn wider, turning)
a[223:269, 132:160] = False                      # needle bar, presser foot and bar

# Trace (potrace). Holes (the swirls) come out as reversed subpaths, so fill-rule evenodd.
# Traced in three parts so the table can be darker than the machine: the machine (cream, as in the
# logo), the table top and the table front (dark warm browns; the amber stitches show on them).
def trace(mask):
    plist = potrace.Bitmap(~mask).trace(turdsize=3, alphamax=1.0, opticurve=True, opttolerance=0.2)  # potracer traces the False pixels
    parts = []
    for curve in plist:
        st = curve.start_point
        d = [f"M{st.x:.1f},{st.y:.1f}"]
        for seg in curve.segments:
            if seg.is_corner:
                d.append(f"L{seg.c.x:.1f},{seg.c.y:.1f}L{seg.end_point.x:.1f},{seg.end_point.y:.1f}")
            else:
                d.append(f"C{seg.c1.x:.1f},{seg.c1.y:.1f} {seg.c2.x:.1f},{seg.c2.y:.1f} {seg.end_point.x:.1f},{seg.end_point.y:.1f}")
        d.append("Z")
        parts.append("".join(d))
    return "".join(parts), len(plist)

rows = np.arange(H)[:, None]
TABLE_TOP, TABLE_FRONT = 262, 350  # the table starts at row 262; a 2px gap at 348-349 splits top and front
body, n1 = trace(a & (rows < TABLE_TOP))
table_top, n2 = trace(a & (rows >= TABLE_TOP) & (rows < TABLE_FRONT))
table_front, n3 = trace(a & (rows >= TABLE_FRONT))
plist = range(n1 + n2 + n3)
TABLE, TABLE_EDGE = "#2E2924", "#231F1B"

T = "1.2s"  # one turn of the wheel = one stitch
K = 0.38    # how flat the wheel looks (its width / height); the logo's is 0.22
WX, RX = 553, 37  # wheel centre x and half-width (the logo: 552, 21)

svg = f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" role="img" aria-label="Loading">
<title>Loading</title>
<!-- the table first (dark warm browns, so the cream machine and the amber stitches stand out) -->
<path fill="{TABLE}" d="{table_top}"/>
<path fill="{TABLE_EDGE}" d="{table_front}"/>
<!-- needle bar + needle, behind the head; one stroke per turn -->
<g fill="{CREAM}">
  <g>
    <rect x="135" y="214" width="7" height="46"/>
    <path d="M136 260h5l-2.5 9z"/>
    <animateTransform attributeName="transform" type="translate" values="0 -6;0 4;0 -6" dur="{T}" repeatCount="indefinite" calcMode="spline" keySplines=".45 0 .55 1;.45 0 .55 1"/>
  </g>
  <rect x="149" y="222" width="6" height="22"/>
  <rect x="142" y="244" width="9" height="5"/>
</g>
<!-- handwheel: a little more open than in the logo so its turning shows; spokes and hub spin in
     the wheel's perspective (a rotation inside a frame squashed to the wheel's shape) -->
<clipPath id="dkHole"><ellipse cx="{WX}" cy="112" rx="{RX - 7}" ry="91"/></clipPath>
<g clip-path="url(#dkHole)">
  <g transform="translate({WX} 112) scale({K} 1)">
    <g fill="none" stroke="{CREAM}">
      <g stroke-width="4" vector-effect="non-scaling-stroke">
        <line x1="0" y1="-95" x2="0" y2="95" vector-effect="non-scaling-stroke"/>
        <line x1="-95" y1="0" x2="95" y2="0" vector-effect="non-scaling-stroke"/>
        <line x1="-67" y1="-67" x2="67" y2="67" vector-effect="non-scaling-stroke"/>
        <line x1="-67" y1="67" x2="67" y2="-67" vector-effect="non-scaling-stroke"/>
      </g>
      <circle r="16" fill="{CREAM}" stroke="none"/>
      <circle r="64" stroke-width="2" stroke-dasharray="6 18" vector-effect="non-scaling-stroke"/>
      <animateTransform attributeName="transform" type="rotate" from="0" to="360" dur="{T}" repeatCount="indefinite"/>
    </g>
  </g>
</g>
<ellipse cx="{WX}" cy="112" rx="{RX - 3.5}" ry="95" fill="none" stroke="{CREAM}" stroke-width="8"/>
<!-- the machine -->
<path fill="{CREAM}" fill-rule="evenodd" d="{body}"/>
<!-- stitches running out from the needle along the table -->
<path d="M44 334L134 274" stroke="{AMBER}" stroke-width="7" stroke-dasharray="12 7" fill="none">
  <animate attributeName="stroke-dashoffset" from="0" to="19" dur="{T}" repeatCount="indefinite"/>
</path>
</svg>'''
open(OUT, "w").write(svg)
print(OUT, len(svg), "bytes,", len(plist), "traced shapes")
