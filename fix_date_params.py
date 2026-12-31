from pathlib import Path
root=Path(r'C:\Users\User-011437\Desktop\Frotas\frotas_ffa')
for p in root.glob('aceitetoaqui*.php'):
 s=p.read_text(encoding='utf-8')
 s=s.replace("dataac >= ':p1 00:00:00'", "dataac >= :p1")
 s=s.replace("':p0' => $idtbsupervisor, ':p1' => $data", "':p0' => $idtbsupervisor, ':p1' => $data . ' 00:00:00'")
 p.write_text(s,encoding='utf-8')
 print('fixed',p.name)
