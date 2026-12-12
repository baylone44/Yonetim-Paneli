quest servis begin
	state start begin
		function TeleportIsAvailable()
			local maps = { 5, 7, 25, 27, 28, 45, 47, 79, 81, 112, 113, 206, 211, 212, 213, 351, 352 }
			for i = 1, table.getn(maps) do
				if pc.get_map_index() == maps[i] then
					return true
				end
			end
			if pc.in_dungeon() == true then
				return true
			end
			return true
		end
		
		when 70058.use begin
			if not servis.TeleportIsAvailable() then
				say_title("Isinlanma Yuzugu: ")
				say("")
				say_reward("Bu haritada bir noktaya isinlanamazsin.")
				return
			end
			say_size(350,350)
			say_title("Isinlanma Yuzugu: ")
			say("")
			say_reward("Nereye isinlanmak istiyorsun ?")
			local s = select("Sehirler","Orman Bolgeleri","Orumcek Zindani","Surgen Magarasi","Diger Bolgeler","Vazgec ")
			if s == 1 then
				local ss = select("Yongan (Lv.1~25)","Jayang Bolgesi (Lv.26~37)","Joan (Lv.1~25)","Bokjung Bolgesi (Lv.26~37)","Pyungmoo (Lv.1~25)","Bakra Bolgesi (Lv.26~37)","Vazgec ")
				local warps = { 465800,958200,357400,877200,52100,154100,137100,239400,965000,273900,867800,240700 }
				if ss == 7 then
					return
				end
				if ss == 1 then
					if pc.get_level() < 1 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 1-120 gerekli.")
						return
					end
				end
				if ss == 2 then
					if pc.get_level() < 26 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 26-120 gerekli.")
						return
					end
				end
				if ss == 3 then
					if pc.get_level() < 1 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 1-120 gerekli.")
						return
					end
				end
				if ss == 4 then
					if pc.get_level() < 26 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 26-120 gerekli.")
						return
					end
				end
				if ss == 5 then
					if pc.get_level() < 1 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 1-120 gerekli.")
						return
					end
				end
				if ss == 6 then
					if pc.get_level() < 26 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 26-120 gerekli.")
						return
					end
				end
				pc.warp(warps[2*ss-1],warps[2*ss])
			end
			if s == 2 then
				local ss = select("Hayalet Orman (Lv.65~70)","Kizil Orman Giris (Lv.74~77)","Kizil Orman Sonu (Lv.74~77)","Vazgec ")
				local warps = { 288700,5700,1119900,70800,1118100,8600 }
				if ss == 4 then
					return
				end
				if ss == 1 then
					if pc.get_level() < 65 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 65-120 gerekli.")
						return
					end
				end
				if ss == 2 then
					if pc.get_level() < 74 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 74-120 gerekli.")
						return
					end
				end
				if ss == 3 then
					if pc.get_level() < 74 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 74-120 gerekli.")
						return
					end
				end
				pc.warp(warps[2*ss-1],warps[2*ss])
			end
			if s == 3 then
				local ss = select("Orumcek Zindani 1 (Lv.57~69)","Orumcek Zindani 2 (Lv.65~78)","Vazgec ")
				local warps = { 59800,497300,704100,521900 }
				if ss == 3 then
					return
				end
				if ss == 1 then
					if pc.get_level() < 57 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 57-120 gerekli.")
						return
					end
				end
				if ss == 2 then
					if pc.get_level() < 50 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 50-120 gerekli.")
						return
					end
				end
				pc.warp(warps[2*ss-1],warps[2*ss])
			end
			if s == 4 then
				if pc.get_level() < 1 or pc.get_level() > 120 then
					syschat("Bu bolge icin seviye 1-120 gerekli.")
					return
				end
				pc.warp(284400,810700)
			end
			if s == 5 then
				local ss = select("Seungryong Vadisi (Lv.34~49)","Sohan Dagi (Lv.49~65)","Yongbi Colu (Lv.37~50)","Doyyumhwan (Lv.69~72)","Devler Diyari (Lv.65-70)","Seytan Kulesi (Lv.57~69)","Seytan Katakombu (Lv.75~80)","Kirmizi Ejderha Kalesi (Lv.90~120)","Nemerenin Gozetleme Kulesi (Lv.90~120)","Vazgec ")
				local warps = { 336000,755600,436400,215600,296800,547400,600800,687400,829900,763300,590500,110500,591100,99300,600600,707200,432792,165998 }
				if ss == 10 then
					return
				end
				if ss == 1 then
					if pc.get_level() < 34 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 34-120 gerekli.")
						return
					end
				end
				if ss == 2 then
					if pc.get_level() < 49 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 49-120 gerekli.")
						return
					end
				end
				if ss == 3 then
					if pc.get_level() < 37 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 37-120 gerekli.")
						return
					end
				end
				if ss == 4 then
					if pc.get_level() < 69 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 69-120 gerekli.")
						return
					end
				end
				if ss == 5 then
					if pc.get_level() < 65 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 65-120 gerekli.")
						return
					end
				end
				if ss == 6 then
					if pc.get_level() < 57 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 57-120 gerekli.")
						return
					end
				end
				if ss == 7 then
					if pc.get_level() < 75 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 75-120 gerekli.")
						return
					end
				end
				if ss == 8 then
					if pc.get_level() < 90 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 90-120 gerekli.")
						return
					end
				end
				if ss == 9 then
					if pc.get_level() < 90 or pc.get_level() > 120 then
						syschat("Bu bolge icin seviye 90-120 gerekli.")
						return
					end
				end
				pc.warp(warps[2*ss-1],warps[2*ss])
			end
		end
	end
end
